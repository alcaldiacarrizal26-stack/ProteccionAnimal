<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\CaseReport;
use App\Models\Campaign;
use App\Models\CitizenRequest;
use App\Models\PortalNotification;
use App\Models\SupportTicket;
use App\Models\User;
use App\Http\Requests\AdminUpdateProfileRequest;
use App\Services\AdminAuditLogger;
use App\Services\DatabaseStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminPortalController extends Controller
{
    public function profile(Request $request)
    {
        Gate::authorize('view', $request->user());

        return view('admin.profile', ['user' => $request->user()]);
    }

    public function updateProfile(AdminUpdateProfileRequest $request, AdminAuditLogger $auditLogger)
    {
        Gate::authorize('update', $request->user());
        $data = $request->validated();

        $user = $request->user();
        $user->fill([
            'nombre' => trim($data['nombre']),
            'apellido' => trim($data['apellido']),
            'telefono' => $data['telefono'] ?? null,
        ]);
        if (!empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
        $auditLogger->record($request, 'perfil_actualizado', 'Perfil administrativo actualizado.');

        return back()->with('status', 'Perfil actualizado correctamente.');
    }

    public function dashboard(DatabaseStatusService $databaseStatus)
    {
        $pendingRequests = CitizenRequest::whereHas('requestStatus', fn (Builder $q) => $q->where('codigo', 'pendiente'))->count();
        $pendingReports = CaseReport::whereIn('estado', ['pendiente', 'en_revision'])->count();

        return view('admin.dashboard', [
            'counts' => [
                'users' => User::count(), 'requests' => CitizenRequest::count(), 'reports' => CaseReport::count(),
                'tickets' => SupportTicket::count(), 'animals' => Animal::count(),
                'pending' => $pendingRequests + $pendingReports,
            ],
            'recentUsers' => User::with('roles')->latest()->take(6)->get(),
            'recentRequests' => CitizenRequest::with(['user', 'requestType', 'requestStatus'])->latest()->take(6)->get(),
            'recentReports' => CaseReport::with('user')->latest()->take(5)->get(),
            'db' => $databaseStatus->current(),
        ]);
    }

    public function search(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) return response()->json([]);
        $like = '%'.mb_strtolower($term).'%';
        $results = [];

        $modules = [
            ['Panel principal', 'admin.panel'], ['Usuarios', 'admin.usuarios'],
            ['Roles y permisos', 'admin.roles'], ['Solicitudes', 'admin.solicitudes'],
            ['Reportes ciudadanos', 'admin.reportes'], ['Actividad y auditoría', 'admin.auditoria'],
            ['Base de datos y copias de seguridad', 'admin.database'], ['Tickets de soporte', 'admin.soporte'],
            ['Censo de animales', 'director.censo'], ['Campañas', 'director.campanas'],
            ['Informes de gestión', 'director.estadisticas'],
        ];
        foreach ($modules as [$label, $routeName]) {
            if (str_contains(mb_strtolower($label), mb_strtolower($term))) {
                $results[] = ['label' => 'Módulo: '.$label, 'url' => route($routeName)];
            }
        }

        foreach (User::query()->where(fn ($q) => $q->whereRaw("LOWER(COALESCE(nombre, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(apellido, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(email, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(cedula, '')) LIKE ?", [$like]))->latest()->take(4)->get() as $user) {
            $results[] = ['label' => 'Usuario: '.$user->nombre.' '.$user->apellido, 'url' => route('admin.usuarios', ['q' => $user->email])];
        }
        foreach (CitizenRequest::query()->with(['requestType','user'])->where(fn ($q) => $q->whereRaw("LOWER(COALESCE(numero_solicitud, '')) LIKE ?", [$like])
            
            ->orWhereHas('requestType', fn ($t) => $t->whereRaw("LOWER(COALESCE(codigo, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(nombre, '')) LIKE ?", [$like]))
            ->orWhereHas('user', fn ($u) => $u->whereRaw("LOWER(COALESCE(nombre, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(apellido, '')) LIKE ?", [$like])))
            ->latest()->take(3)->get() as $item) {
            $results[] = ['label' => 'Solicitud: '.$item->numero_solicitud.' · '.($item->requestType?->nombre ?? $item->tipo), 'url' => route('admin.solicitudes', ['q' => $item->numero_solicitud])];
        }
        foreach (Animal::query()->where(fn ($q) => $q->whereRaw("LOWER(COALESCE(nombre, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(especie, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(raza, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(numero_planilla, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(cuidador_nombre, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(cuidador_apellido, '')) LIKE ?", [$like]))->latest()->take(3)->get() as $animal) {
            $results[] = ['label' => 'Animal: '.$animal->nombre.' · '.($animal->numero_planilla ?? $animal->especie), 'url' => route('director.censo.detalle', $animal)];
        }
        foreach (Campaign::query()->where(fn ($q) => $q->whereRaw("LOWER(COALESCE(titulo, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(tipo, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(ubicacion, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]))->latest()->take(3)->get() as $campaign) {
            $results[] = ['label' => 'Campaña: '.$campaign->titulo, 'url' => route('director.campanas')];
        }
        foreach (CaseReport::query()->where(fn ($q) => $q->whereRaw("LOWER(COALESCE(numero_reporte, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(tipo, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(ubicacion, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]))->latest()->take(3)->get() as $item) {
            $results[] = ['label' => 'Reporte: '.$item->numero_reporte.' · '.$item->tipo, 'url' => route('admin.reportes', ['q' => $item->numero_reporte])];
        }
        foreach (SupportTicket::query()->where(fn ($q) => $q->whereRaw("LOWER(COALESCE(numero_ticket, '')) LIKE ?", [$like])
            ->orWhereRaw("LOWER(COALESCE(asunto, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]))->latest()->take(3)->get() as $ticket) {
            $results[] = ['label' => 'Ticket: '.$ticket->numero_ticket.' · '.$ticket->asunto, 'url' => route('admin.soporte', ['q' => $ticket->numero_ticket])];
        }
        return response()->json(array_slice($results, 0, 12));
    }

    public function requests(Request $request)
    {
        $query = CitizenRequest::with(['user', 'requestType', 'requestStatus']);
        if ($request->filled('estado')) {
            $status = $request->query('estado');
            $query->whereHas('requestStatus', fn ($q) => $q->where('codigo', $status));
        }
        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(fn ($q) => $q->where('numero_solicitud', 'like', $term)
                ->orWhereHas('requestType', fn ($t) => $t->where('codigo', 'like', $term)->orWhere('nombre', 'like', $term)));
        }
        return view('admin.requests', ['items' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function reports(Request $request)
    {
        $query = CaseReport::with('user');
        if ($request->filled('estado')) $query->where('estado', $request->query('estado'));
        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(fn ($q) => $q->where('numero_reporte', 'like', $term)->orWhere('tipo', 'like', $term)->orWhere('ubicacion', 'like', $term));
        }
        return view('admin.reports', ['items' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function notifications(Request $request)
    {
        $notifications = $request->user()->portalNotifications()->latest()->paginate(15);
        $unreadCount = $request->user()->portalNotifications()->whereNull('leida_at')->count();
        return view('admin.notifications', compact('notifications', 'unreadCount'));
    }

    public function markNotificationsRead(Request $request)
    {
        $request->user()->portalNotifications()->whereNull('leida_at')->update(['leida_at' => now()]);
        return back()->with('status', 'Notificaciones marcadas como leídas.');
    }

}
