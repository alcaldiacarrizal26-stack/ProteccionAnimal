<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupportTicketRequest;
use App\Http\Requests\UpdatePortalEmailRequest;
use App\Http\Requests\UpdatePortalPasswordRequest;
use App\Models\Animal;
use App\Models\Campaign;
use App\Models\CaseReport;
use App\Models\CitizenRequest;
use App\Models\PortalNotification;
use App\Models\SupportTicket;
use App\Notifications\EmailChangedNotification;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DirectorPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $this->ensureDirector($request);

        return view('director.dashboard', [
            'counts' => [
                'solicitudes' => CitizenRequest::count(),
                'pendientes' => CitizenRequest::whereHas('requestStatus', fn ($query) => $query->where('codigo', 'pendiente'))->count(),
                'reportes' => CaseReport::count(),
                'animales' => Animal::count(),
                'campanas' => Campaign::count(),
            ],
            'requests' => CitizenRequest::with(['user', 'requestType', 'requestStatus'])->latest()->take(6)->get(),
            'reports' => CaseReport::with('user')->latest()->take(5)->get(),
            'animals' => Animal::with('user')->latest()->take(5)->get(),
            'unread' => PortalNotification::where('user_id', $request->user()->id)
                ->whereNull('leida_at')
                ->count(),
        ]);
    }

    public function search(Request $request)
    {
        $this->ensureDirector($request);
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $like = '%'.mb_strtolower($term).'%';
        $results = [];

        foreach (CitizenRequest::query()->with('requestType')->where(function ($query) use ($like): void {
            $query->whereRaw('LOWER(numero_solicitud) LIKE ?', [$like])
                ->orWhereHas('requestType', fn ($type) => $type
                    ->whereRaw('LOWER(codigo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nombre) LIKE ?', [$like]));
        })->latest()->take(3)->get() as $item) {
            $results[] = [
                'label' => 'Solicitud: '.$item->numero_solicitud.' · '.($item->requestType?->nombre ?? $item->tipo),
                'url' => route('director.solicitudes.detalle', $item),
            ];
        }

        foreach (CaseReport::query()->where(function ($query) use ($like): void {
            $query->whereRaw('LOWER(numero_reporte) LIKE ?', [$like])
                ->orWhereRaw('LOWER(tipo) LIKE ?', [$like])
                ->orWhereRaw('LOWER(ubicacion) LIKE ?', [$like]);
        })->latest()->take(3)->get() as $item) {
            $results[] = [
                'label' => 'Reporte: '.$item->numero_reporte.' · '.$item->tipo,
                'url' => route('director.reportes.detalle', $item),
            ];
        }

        foreach (Animal::query()->where(function ($query) use ($like): void {
            $query->whereRaw('LOWER(nombre) LIKE ?', [$like])
                ->orWhereRaw('LOWER(numero_planilla) LIKE ?', [$like]);
        })->latest()->take(3)->get() as $animal) {
            $results[] = [
                'label' => 'Animal: '.$animal->nombre.' · '.$animal->numero_planilla,
                'url' => route('director.censo.detalle', $animal),
            ];
        }

        foreach (Campaign::query()->where(function ($query) use ($like): void {
            $query->whereRaw('LOWER(titulo) LIKE ?', [$like])
                ->orWhereRaw('LOWER(tipo) LIKE ?', [$like]);
        })->latest()->take(3)->get() as $campaign) {
            $results[] = ['label' => 'Campaña: '.$campaign->titulo, 'url' => route('director.campanas')];
        }

        foreach (SupportTicket::query()->where(function ($query) use ($like): void {
            $query->whereRaw('LOWER(numero_ticket) LIKE ?', [$like])
                ->orWhereRaw('LOWER(asunto) LIKE ?', [$like]);
        })->latest()->take(3)->get() as $ticket) {
            $results[] = ['label' => 'Ticket: '.$ticket->numero_ticket.' · '.$ticket->asunto, 'url' => route('director.soporte')];
        }

        return response()->json(array_slice($results, 0, 10));
    }

    public function support(Request $request): View
    {
        $this->ensureDirector($request);
        $items = SupportTicket::with('user')->latest()->paginate(12);

        return view('director.support', compact('items'));
    }

    public function storeSupport(StoreSupportTicketRequest $request): RedirectResponse
    {
        $this->ensureDirector($request);
        $data = $request->validated();
        $ticket = SupportTicket::create([
            'user_id' => $request->user()->id,
            ...$data,
            'estado' => 'pendiente',
            'numero_ticket' => 'ST-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
        ]);

        return redirect()->route('director.soporte')->with('status', 'Ticket '.$ticket->numero_ticket.' creado correctamente.');
    }

    public function profile(Request $request): View
    {
        $this->ensureDirector($request);

        return view('director.profile');
    }

    public function updateEmail(UpdatePortalEmailRequest $request): RedirectResponse
    {
        $this->ensureDirector($request);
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

        return redirect()->route('verification.notice')
            ->with('status', 'Correo actualizado. Confirma el nuevo correo para volver a usar el panel.');
    }

    public function updatePassword(UpdatePortalPasswordRequest $request): RedirectResponse
    {
        $this->ensureDirector($request);
        $data = $request->validated();
        $user = $request->user();
        $user->password = $data['password'];
        $user->save();

        try {
            $user->notify(new PasswordChangedNotification);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->with('status', 'Contraseña actualizada correctamente.');
    }

    public function notifications(Request $request): View
    {
        $this->ensureDirector($request);
        $notifications = $request->user()->portalNotifications()->latest()->paginate(15);
        $unreadCount = $request->user()->portalNotifications()->whereNull('leida_at')->count();

        return view('director.notifications', compact('notifications', 'unreadCount'));
    }

    public function markRead(Request $request): RedirectResponse
    {
        $this->ensureDirector($request);
        $request->user()->portalNotifications()->whereNull('leida_at')->update(['leida_at' => now()]);

        return back()->with('status', 'Notificaciones marcadas como leídas.');
    }

    private function ensureDirector(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['director', 'administrador'], true), 403, 'Acceso exclusivo a dirección.');
    }
}
