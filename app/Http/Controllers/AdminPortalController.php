<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\CaseReport;
use App\Models\Campaign;
use App\Models\CitizenRequest;
use App\Models\PortalNotification;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\PostgresBackupService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminPortalController extends Controller
{
    public function createUser()
    {
        return view('admin.user-form');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'tipo_cedula' => ['required', Rule::in(['V', 'E'])],
            'numero_cedula' => ['required', 'regex:/^[0-9]{1,8}$/'],
            'telefono' => ['required', 'regex:/^04[0-9]{9}$/'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['ciudadano', 'director', 'administrador'])],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
        ], [
            'numero_cedula.regex' => 'La cédula debe contener entre 1 y 8 números.',
            'telefono.regex' => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $role = Role::query()->firstOrCreate(['nombre' => $data['role']]);
        $user = User::create([
            'nombre' => trim($data['nombre']),
            'apellido' => trim($data['apellido']),
            'cedula' => $data['tipo_cedula'].'-'.$data['numero_cedula'],
            'email' => $data['email'],
            'telefono' => $data['telefono'],
            'password' => $data['password'],
        ]);
        $user->roles()->sync([$role->id]);

        event(new Registered($user));
        $this->writeAudit('usuario_creado', 'Usuario #'.$user->id.'; rol='.$data['role']);

        return redirect()->route('admin.usuarios')->with('status', 'Usuario creado correctamente.');
    }

    public function profile(Request $request)
    {
        return view('admin.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'telefono' => ['nullable', 'regex:/^04[0-9]{9}$/'],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
        ], ['password.confirmed' => 'Las contraseñas no coinciden.']);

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
        $this->writeAudit('perfil_actualizado', 'Perfil administrativo actualizado.');

        return back()->with('status', 'Perfil actualizado correctamente.');
    }

    private function writeAudit(string $action, string $detail = ''): void
    {
        if (Schema::hasTable('admin_audits')) {
            DB::table('admin_audits')->insert([
                'user_id' => auth()->id(), 'action' => $action, 'detail' => $detail,
                'ip' => request()->ip(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function dashboard()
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
            'db' => $this->dbStatus(),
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

    private function dbStatus(): array
    {
        try {
            DB::select('SELECT 1');
            $connection = config('database.default');
            $recent = collect(Storage::disk('local')->files('PostgreSQL'))
                ->map(fn ($file) => Storage::disk('local')->lastModified($file))->max();
            $state = (!$recent || $recent < now()->subDays(2)->timestamp) ? 'preventivo' : 'estable';
            return ['state' => $state, 'connection' => $connection,
                'message' => $state === 'estable' ? 'Conexión verificada y existe una copia reciente.' : 'Conexión disponible; se recomienda crear o verificar una copia reciente.'];
        } catch (\Throwable $e) {
            return ['state' => 'peligro', 'connection' => config('database.default'), 'message' => 'No fue posible comprobar la conexión.'];
        }
    }

    public function users(Request $request)
    {
        $query = User::with('roles');
        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(fn ($q) => $q->where('nombre', 'like', $term)->orWhere('apellido', 'like', $term)
                ->orWhere('email', 'like', $term)->orWhere('cedula', 'like', $term));
        }
        if ($request->filled('role')) {
            $role = $request->query('role');
            $query->whereHas('roles', fn ($r) => $r->where('nombre', $role));
        }
        $users = $query->latest()->paginate(15)->withQueryString();
        $onlineUserIds = collect();
        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            $onlineUserIds = DB::table(config('session.table', 'sessions'))
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
                ->whereIn('user_id', $users->getCollection()->pluck('id'))
                ->pluck('user_id')->unique();
        }
        return view('admin.users-index', compact('users', 'onlineUserIds'));
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['ciudadano', 'director', 'administrador'])],
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'telefono' => ['nullable', 'regex:/^04[0-9]{9}$/'],
        ]);
        if ($user->id === auth()->id() && $data['role'] !== 'administrador') {
            return back()->withErrors(['role' => 'No puedes quitarte tu propio rol de administrador.']);
        }
        $role = Role::query()->firstOrCreate(['nombre' => $data['role']]);
        $user->fill(['nombre' => trim($data['nombre']), 'apellido' => trim($data['apellido']), 'telefono' => $data['telefono'] ?? null])->save();
        $user->roles()->sync([$role->id]);
        $this->writeAudit('usuario_actualizado', 'Usuario #'.$user->id.'; rol='.$data['role']);
        return back()->with('status', 'Usuario actualizado correctamente.');
    }

    public function toggleUserStatus(Request $request, User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['role' => 'No puedes desactivar tu propia cuenta.']);
        }
        $deactivate = $user->deactivated_at === null;
        $user->forceFill(['deactivated_at' => $deactivate ? now() : null])->save();
        if ($deactivate && config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
        $this->writeAudit($deactivate ? 'usuario_desactivado' : 'usuario_reactivado', 'Usuario #'.$user->id);

        return back()->with('status', $deactivate ? 'Cuenta desactivada.' : 'Cuenta reactivada.');
    }

    public function roles()
    {
        return view('admin.roles', ['roles' => [
            ['key' => 'administrador', 'name' => 'Administrador', 'description' => 'Control de usuarios, permisos, auditoría y copias de seguridad.'],
            ['key' => 'director', 'name' => 'Director', 'description' => 'Gestiona solicitudes, reportes, campañas, censo y soporte.'],
            ['key' => 'ciudadano', 'name' => 'Ciudadano', 'description' => 'Registra animales, solicitudes, reportes y tickets de soporte.'],
        ]]);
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

    public function activityAudit(Request $request)
    {
        if (Schema::hasTable('admin_audits')) {
            $query = DB::table('admin_audits')->leftJoin('users', 'users.id', '=', 'admin_audits.user_id')
                ->select('admin_audits.*', 'users.nombre', 'users.apellido');
            if ($request->filled('q')) {
                $term = '%'.$request->query('q').'%';
                $query->where(fn ($builder) => $builder->where('action', 'like', $term)->orWhere('detail', 'like', $term));
            }
            $items = $query->latest('admin_audits.created_at')->paginate(25)->withQueryString();
        } else {
            $items = new LengthAwarePaginator([], 0, 25, 1, ['path' => $request->url(), 'query' => $request->query()]);
        }
        return view('admin.activity-audit', [
            'items' => $items,
            'recentUsers' => User::with('roles')->latest()->take(8)->get(),
            'recentRequests' => CitizenRequest::with(['requestType', 'requestStatus'])->latest()->take(8)->get(),
            'recentReports' => CaseReport::latest()->take(8)->get(),
            'recentTickets' => SupportTicket::latest()->take(8)->get(),
        ]);
    }

    public function database()
    {
        $backups = collect(Storage::disk('local')->files('PostgreSQL'))
            ->filter(fn ($file) => str_ends_with(strtolower($file), '.dump'))
            ->sortDesc()->take(20)->values();
        return view('admin.database', ['db' => $this->dbStatus(), 'backups' => $backups]);
    }

    public function downloadBackup(string $filename)
    {
        abort_unless($filename === basename($filename) && preg_match('/^proteccion-animal-[0-9]{8}-[0-9]{6}-[a-f0-9]+\.dump$/i', $filename), 404);
        $path = 'PostgreSQL/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);
        $this->writeAudit('copia_seguridad_descargada', $filename);
        return Storage::disk('local')->download($path, $filename, ['Content-Type' => 'application/octet-stream']);
    }

    public function backup(PostgresBackupService $backups)
    {
        try { $path = $backups->create(); }
        catch (\RuntimeException $exception) { return back()->withErrors(['backup' => $exception->getMessage()]); }
        $this->writeAudit('copia_seguridad_creada', $path);
        return back()->with('status', 'Copia PostgreSQL creada en /'.$path);
    }

    public function tickets(Request $request)
    {
        $query = SupportTicket::with('user');
        if ($request->filled('estado')) $query->where('estado', $request->query('estado'));
        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(fn ($q) => $q->where('numero_ticket', 'like', $term)->orWhere('asunto', 'like', $term));
        }
        return view('admin.tickets', ['items' => $query->latest()->paginate(15)->withQueryString()]);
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

    public function replyTicket(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'respuesta' => ['required', 'string', 'max:5000'],
            'estado' => ['required', Rule::in(['pendiente', 'en_proceso', 'resuelto', 'cerrado'])],
        ]);
        if (Schema::hasColumn('support_tickets', 'respuesta')) $ticket->respuesta = $data['respuesta'];
        $ticket->estado = $data['estado'];
        $ticket->save();
        PortalNotification::create([
            'user_id' => $ticket->user_id, 'titulo' => 'Actualización de soporte',
            'mensaje' => 'Tu ticket '.$ticket->numero_ticket.' recibió una respuesta.',
            'tipo' => 'soporte', 'url' => route('ciudadano.soporte'),
        ]);
        $this->writeAudit('ticket_respondido', $ticket->numero_ticket);
        return back()->with('status', 'Respuesta guardada y notificación enviada.');
    }

}
