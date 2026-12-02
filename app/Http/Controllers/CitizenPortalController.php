<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupportTicketRequest;
use App\Http\Requests\UpdatePortalEmailRequest;
use App\Http\Requests\UpdatePortalPasswordRequest;
use App\Models\Campaign;
use App\Models\PortalNotification;
use App\Models\SupportTicket;
use App\Notifications\EmailChangedNotification;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CitizenPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->roles()->where('nombre', 'ciudadano')->exists(), 403, 'Esta sección es exclusiva para ciudadanos.');

        $animals = $user->animals()->latest()->take(4)->get();
        $requests = $user->citizenRequests()
            ->with(['requestType', 'requestStatus'])
            ->latest()
            ->take(5)
            ->get();
        $reports = $user->caseReports()->latest()->take(5)->get();
        $campaigns = Campaign::query()
            ->where('estado', 'publicada')
            ->where(fn ($query) => $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', today()))
            ->orderBy('fecha_inicio')
            ->take(4)
            ->get();
        $unread = $user->portalNotifications()->whereNull('leida_at')->count();

        return view('citizen.dashboard', compact('user', 'animals', 'requests', 'reports', 'campaigns', 'unread'));
    }

    public function support(Request $request): View
    {
        $this->ensureCitizen($request);
        $tickets = $request->user()->supportTickets()->latest()->paginate(6);

        return view('citizen.support', compact('tickets'));
    }

    public function storeSupport(StoreSupportTicketRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $ticket = SupportTicket::create([
            'user_id' => $request->user()->id,
        ] + $data + [
            'estado' => 'pendiente',
            'numero_ticket' => 'ST-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
        ]);

        return back()->with('status', 'Ticket '.$ticket->numero_ticket.' creado correctamente.');
    }

    public function notifications(Request $request): View
    {
        $this->ensureCitizen($request);
        $user = $request->user();
        $notifications = $user->portalNotifications()->latest()->paginate(12);
        $unreadCount = $user->portalNotifications()->whereNull('leida_at')->count();

        return view('citizen.notifications', compact('notifications', 'unreadCount'));
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $this->ensureCitizen($request);
        $request->user()->portalNotifications()->whereNull('leida_at')->update(['leida_at' => now()]);

        return back()->with('status', 'Todas las notificaciones fueron marcadas como leídas.');
    }

    public function profile(Request $request): View
    {
        $this->ensureCitizen($request);
        $devices = Schema::hasTable('sessions')
            ? DB::table('sessions')
                ->where('user_id', $request->user()->id)
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            : collect();
        $currentSessionId = $request->session()->getId();

        return view('citizen.profile', compact('devices', 'currentSessionId'));
    }

    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        $this->ensureCitizen($request);
        abort_unless(config('session.driver') === 'database' && Schema::hasTable('sessions'), 409, 'La gestión de sesiones no está disponible.');

        $closed = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return back()->with('status', $closed
            ? 'Se cerraron las demás sesiones conectadas.'
            : 'No había otras sesiones conectadas.');
    }

    public function updateEmail(UpdatePortalEmailRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $oldEmail = $user->email;
        $user->email = $data['email'];
        $user->email_verified_at = null;
        $user->save();
        $user->sendEmailVerificationNotification();

        try {
            Notification::route('mail', $oldEmail)
                ->notify(new EmailChangedNotification($data['email']));
        } catch (\Throwable $exception) {
            report($exception);
        }

        PortalNotification::create([
            'user_id' => $user->id,
            'titulo' => 'Correo actualizado',
            'mensaje' => 'Tu correo fue cambiado. Verifica la nueva dirección para volver a usar el panel.',
            'tipo' => 'seguridad',
        ]);

        return redirect()->route('verification.notice')
            ->with('status', 'Correo actualizado. Confirma el nuevo correo para volver a usar el panel.');
    }

    public function updatePassword(UpdatePortalPasswordRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $user->password = $data['password'];
        $user->save();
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

    public function search(Request $request)
    {
        $this->ensureCitizen($request);
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $like = '%'.mb_strtolower($term).'%';
        $items = [];
        $routes = [
            ['Mi panel', 'ciudadano.panel'],
            ['Animales registrados', 'ciudadano.animales'],
            ['Registrar animal', 'ciudadano.animales.create'],
            ['Solicitudes', 'ciudadano.solicitudes'],
            ['Nueva solicitud', 'ciudadano.solicitudes.create'],
            ['Reportar un caso', 'ciudadano.reportes'],
            ['Campañas', 'ciudadano.campanas'],
            ['Soporte técnico', 'ciudadano.soporte'],
            ['Administrar perfil', 'ciudadano.perfil'],
            ['Notificaciones', 'ciudadano.notificaciones'],
        ];
        foreach ($routes as [$label, $routeName]) {
            if (str_contains(mb_strtolower($label), mb_strtolower($term))) {
                $items[] = ['label' => 'Módulo: '.$label, 'url' => route($routeName)];
            }
        }

        foreach ($request->user()->animals()->where(function ($query) use ($like): void {
            foreach (['nombre', 'especie', 'raza', 'color', 'numero_planilla', 'patologias'] as $index => $column) {
                $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                $query->{$method}("LOWER(COALESCE($column, '')) LIKE ?", [$like]);
            }
        })->latest()->take(5)->get() as $animal) {
            $items[] = [
                'label' => 'Animal: '.$animal->nombre.' · '.($animal->numero_planilla ?? $animal->especie),
                'url' => route('ciudadano.animales.show', $animal),
            ];
        }

        foreach ($request->user()->citizenRequests()->with('requestType')->where(function ($query) use ($like): void {
            $query->whereRaw("LOWER(COALESCE(numero_solicitud, '')) LIKE ?", [$like])
                ->orWhereHas('requestType', fn ($type) => $type
                    ->whereRaw("LOWER(COALESCE(codigo, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(nombre, '')) LIKE ?", [$like]));
        })->latest()->take(4)->get() as $citizenRequest) {
            $items[] = [
                'label' => 'Solicitud: '.$citizenRequest->numero_solicitud.' · '.($citizenRequest->requestType?->nombre ?? $citizenRequest->tipo),
                'url' => route('ciudadano.solicitudes'),
            ];
        }

        foreach ($request->user()->caseReports()->where(function ($query) use ($like): void {
            $query->whereRaw("LOWER(COALESCE(numero_reporte, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(tipo, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(ubicacion, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]);
        })->latest()->take(3)->get() as $report) {
            $items[] = ['label' => 'Reporte: '.$report->numero_reporte.' · '.$report->tipo, 'url' => route('ciudadano.reportes')];
        }

        foreach (Campaign::query()->where('estado', 'publicada')->where(function ($query) use ($like): void {
            $query->whereRaw("LOWER(COALESCE(titulo, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(tipo, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(ubicacion, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]);
        })->latest()->take(3)->get() as $campaign) {
            $items[] = ['label' => 'Campaña: '.$campaign->titulo, 'url' => route('ciudadano.campanas')];
        }

        foreach ($request->user()->supportTickets()->where(function ($query) use ($like): void {
            $query->whereRaw("LOWER(COALESCE(numero_ticket, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(asunto, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]);
        })->latest()->take(3)->get() as $ticket) {
            $items[] = ['label' => 'Ticket: '.$ticket->numero_ticket.' · '.$ticket->asunto, 'url' => route('ciudadano.soporte')];
        }

        return response()->json(array_slice($items, 0, 12));
    }

    private function ensureCitizen(Request $request): void
    {
        abort_unless($request->user()->role === 'ciudadano', 403, 'Esta sección es exclusiva para ciudadanos.');
    }
}
