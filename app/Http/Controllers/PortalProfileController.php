<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePortalEmailRequest;
use App\Http\Requests\UpdatePortalPasswordRequest;
use App\Models\PortalNotification;
use App\Models\User;
use App\Notifications\BrandedVerifyEmailNotification;
use App\Notifications\EmailChangedNotification;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PortalProfileController extends Controller
{
    public function show(Request $request): View
    {
        $role = $request->user()->role;
        [$layout, $section, $prefix, $roleLabel] = match ($role) {
            'ciudadano' => ['citizen.layout', 'portal-content', 'ciudadano', 'Ciudadano/a'],
            'director' => ['director.layout', 'content', 'director', 'Director/a'],
            'administrador' => ['admin.layout', 'admin-content', 'admin', 'Administrador/a'],
            default => abort(403),
        };
        $currentSessionId = $request->session()->getId();
        $sessionRows = [];
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            $sessionRows = DB::table('sessions')
                ->where('user_id', $request->user()->id)
                ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)
                ->orderByDesc('last_activity')
                ->get(['id', 'user_agent', 'last_activity'])
                ->all();
        }

        $hasCurrentSession = false;
        foreach ($sessionRows as $session) {
            if ($session->id === $currentSessionId) {
                $hasCurrentSession = true;
                break;
            }
        }
        if (! $hasCurrentSession) {
            $sessionRows[] = (object) [
                'id' => $currentSessionId,
                'user_agent' => $request->userAgent(),
                'last_activity' => now()->timestamp,
            ];
        }

        $devices = collect($sessionRows)->map(fn (object $session): array => [
            'id' => $session->id,
            'name' => $this->deviceName((string) ($session->user_agent ?? '')),
            'is_current' => $session->id === $currentSessionId,
        ])->sortByDesc('is_current')->values();

        return view('common.profile', compact(
            'layout',
            'section',
            'prefix',
            'roleLabel',
            'currentSessionId',
            'devices',
        ));
    }

    public function updateEmail(UpdatePortalEmailRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $oldEmail = $user->email;
        $user->pending_email = $data['email'];
        $user->save();
        $user->notify(new BrandedVerifyEmailNotification($data['email']));

        try {
            Notification::route('mail', $oldEmail)
                ->notify(new EmailChangedNotification($data['email']));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->with('email_change_pending', true);
    }

    public function verifyEmailChange(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_unless(
            is_string($user->pending_email)
                && $user->pending_email !== ''
                && hash_equals(sha1($user->pending_email), $hash),
            403,
        );

        $user->forceFill([
            'email' => $user->pending_email,
            'pending_email' => null,
            'email_verified_at' => now(),
        ])->save();

        event(new Verified($user));

        if (! $request->user()?->is($user)) {
            return redirect()->route('login')->with('status', 'Correo actualizado y verificado. Ya puedes iniciar sesión.');
        }

        return redirect()->route($this->profileRoute($user))->with('email_change_complete', true);
    }

    public function resendEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            is_string($user->pending_email) && $user->pending_email !== '',
            409,
            'No hay un cambio de correo pendiente.',
        );

        $user->notify(new BrandedVerifyEmailNotification($user->pending_email));

        return back()->with([
            'email_change_pending' => true,
            'email_change_resent' => true,
        ]);
    }

    public function updatePassword(UpdatePortalPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);
        PortalNotification::create([
            'user_id' => $user->id,
            'titulo' => 'Contraseña actualizada',
            'mensaje' => 'La contraseña de tu cuenta se cambió correctamente.',
            'tipo' => 'seguridad',
        ]);

        try {
            $user->notify(new PasswordChangedNotification);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->with('status', 'Contraseña actualizada correctamente.');
    }

    public function destroyDevice(Request $request, string $sessionId): RedirectResponse
    {
        abort_if($sessionId === $request->session()->getId(), 403, 'No puedes cerrar la sesión de este dispositivo desde aquí.');
        abort_unless(config('session.driver') === 'database' && Schema::hasTable('sessions'), 409, 'La gestión de sesiones no está disponible.');

        $deleted = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', $sessionId)
            ->delete();

        abort_unless($deleted > 0, 404);

        return back()->with('status', 'Se cerró la sesión del dispositivo seleccionado.');
    }

    private function deviceName(string $userAgent): string
    {
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Microsoft Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'FxiOS/') => 'Firefox',
            str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Navegador desconocido',
        };

        $device = match (true) {
            preg_match('/iPhone|iPad|iPod/i', $userAgent) === 1 => 'iPhone / iPad',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Dispositivo',
        };

        return $browser.' · '.$device;
    }

    private function profileRoute(User $user): string
    {
        return match ($user->role) {
            'ciudadano' => 'ciudadano.perfil',
            'director' => 'director.perfil',
            'administrador' => 'admin.perfil',
            default => abort(403),
        };
    }
}
