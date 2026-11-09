@extends('admin.layout')

@section('admin-content')
<div class="admin-head">
    <div>
        <h1>Usuarios</h1>
        <div class="admin-muted">Consulta cuentas y roles del sistema.</div>
    </div>
    <a class="admin-btn" href="{{ route('admin.usuarios.create') }}">
        <span aria-hidden="true">＋</span> Nuevo usuario
    </a>
</div>

<form class="admin-form" method="GET">
    <input name="q" value="{{ request('q') }}" placeholder="Buscar nombre, correo o cédula">
    <select name="role" aria-label="Filtrar por rol">
        <option value="">Todos los roles</option>
        @foreach (['ciudadano', 'director', 'administrador'] as $role)
            <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
        @endforeach
    </select>
    <button class="admin-btn" type="submit">Filtrar</button>
    <a class="admin-btn alt" href="{{ route('admin.usuarios') }}">Limpiar</a>
</form>

<section class="admin-panel">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Usuario</th><th>Correo</th><th>Cédula</th><th>Rol</th><th>Teléfono</th><th>Estado</th><th>Fecha de alta</th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td>{{ $user->nombre }} {{ $user->apellido }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->cedula }}</td>
                    <td><span class="admin-badge">{{ ucfirst($user->role ?? 'ciudadano') }}</span></td>
                    <td>{{ $user->telefono ?: 'No registrado' }}</td>
                    <td>@if($user->deactivated_at)<span class="admin-badge"><span aria-hidden="true">●</span> Desactivada</span>@elseif($onlineUserIds->contains($user->id))<span class="admin-badge good"><span aria-hidden="true">●</span> En línea</span>@else<span class="admin-badge"><span aria-hidden="true">●</span> Desconectado</span>@endif</td>
                    <td>
                        {{ $user->created_at?->format('d/m/Y') }}
                        <details style="margin-top:8px">
                            <summary style="cursor:pointer;color:#8054bb">Editar usuario</summary>
                            <form method="POST" action="{{ route('admin.usuarios.update', $user) }}" style="min-width:220px;display:grid;gap:8px;margin-top:8px">
                                @csrf
                                @method('PATCH')
                                <input name="nombre" value="{{ $user->nombre }}" maxlength="80" required aria-label="Nombre">
                                <input name="apellido" value="{{ $user->apellido }}" maxlength="80" required aria-label="Apellido">
                                <input name="telefono" value="{{ $user->telefono }}" maxlength="11" pattern="04[0-9]{9}" aria-label="Teléfono" placeholder="Teléfono">
                                <select name="role" aria-label="Rol" required>
                                    @foreach (['ciudadano', 'director', 'administrador'] as $role)
                                        <option value="{{ $role }}" @selected(($user->role ?? 'ciudadano') === $role)>{{ ucfirst($role) }}</option>
                                    @endforeach
                                </select>
                                <button class="admin-btn" type="submit">Guardar cambios</button>
                            </form>
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.usuarios.estado', $user) }}" style="margin-top:8px">
                                    @csrf
                                    @method('PATCH')
                                    <button class="admin-btn alt" type="submit">{{ $user->deactivated_at ? 'Reactivar cuenta' : 'Desactivar cuenta' }}</button>
                                </form>
                            @endif
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No se encontraron usuarios.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="admin-pagination">{{ $users->links() }}</div>
</section>
@endsection
