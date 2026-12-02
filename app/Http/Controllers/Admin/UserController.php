<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminStoreUserRequest;
use App\Http\Requests\AdminUpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UserController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.user-form');
    }

    public function store(AdminStoreUserRequest $request, AdminAuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', User::class);
        $data = $request->validated();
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
        $auditLogger->record($request, 'usuario_creado', 'Usuario #'.$user->id.'; rol='.$data['role']);

        return redirect()->route('admin.usuarios')->with('status', 'Usuario creado correctamente.');
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $query = User::with('roles');
        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(fn ($builder) => $builder->where('nombre', 'like', $term)
                ->orWhere('apellido', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('cedula', 'like', $term));
        }
        if ($request->filled('role')) {
            $role = $request->query('role');
            $query->whereHas('roles', fn ($builder) => $builder->where('nombre', $role));
        }

        $users = $query->latest()->paginate(15)->withQueryString();
        $onlineUserIds = collect();
        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            $onlineUserIds = DB::table(config('session.table', 'sessions'))
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
                ->whereIn('user_id', $users->getCollection()->pluck('id'))
                ->pluck('user_id')
                ->unique();
        }

        return view('admin.users-index', compact('users', 'onlineUserIds'));
    }

    public function update(
        AdminUpdateUserRequest $request,
        User $user,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        Gate::authorize('update', $user);
        $data = $request->validated();
        if ($user->id === $request->user()->id && $data['role'] !== 'administrador') {
            return back()->withErrors(['role' => 'No puedes quitarte tu propio rol de administrador.']);
        }

        $role = Role::query()->firstOrCreate(['nombre' => $data['role']]);
        $user->fill([
            'nombre' => trim($data['nombre']),
            'apellido' => trim($data['apellido']),
            'telefono' => $data['telefono'] ?? null,
        ])->save();
        $user->roles()->sync([$role->id]);
        $auditLogger->record($request, 'usuario_actualizado', 'Usuario #'.$user->id.'; rol='.$data['role']);

        return back()->with('status', 'Usuario actualizado correctamente.');
    }

    public function toggleStatus(
        Request $request,
        User $user,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        Gate::authorize('changeStatus', $user);
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['role' => 'No puedes desactivar tu propia cuenta.']);
        }

        $deactivate = $user->deactivated_at === null;
        $user->forceFill(['deactivated_at' => $deactivate ? now() : null])->save();
        if ($deactivate && config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
        $auditLogger->record(
            $request,
            $deactivate ? 'usuario_desactivado' : 'usuario_reactivado',
            'Usuario #'.$user->id,
        );

        return back()->with('status', $deactivate ? 'Cuenta desactivada.' : 'Cuenta reactivada.');
    }

    public function roles(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.roles', ['roles' => [
            ['key' => 'administrador', 'name' => 'Administrador', 'description' => 'Control de usuarios, permisos, auditoría y copias de seguridad.'],
            ['key' => 'director', 'name' => 'Director', 'description' => 'Gestiona solicitudes, reportes, campañas, censo y soporte.'],
            ['key' => 'ciudadano', 'name' => 'Ciudadano', 'description' => 'Registra animales, solicitudes, reportes y tickets de soporte.'],
        ]]);
    }
}
