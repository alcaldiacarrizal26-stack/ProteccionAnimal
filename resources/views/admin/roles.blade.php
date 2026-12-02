@extends('admin.layout')

@section('admin-content')
    <div class="admin-head">
        <div>
            <h1>Roles y permisos</h1>
            <div class="admin-muted">Los permisos se aplican en el servidor según el rol asignado.</div>
        </div>
    </div>

    <div class="admin-cards">
        @foreach ($roles as $role)
            <section class="admin-card">
                <small><i class="accent admin-role-accent"></i>Rol</small>
                <h2>{{ $role['name'] }}</h2>
                <p class="admin-muted">{{ $role['description'] }}</p>
                <span class="admin-badge">{{ $role['key'] }}</span>
            </section>
        @endforeach
    </div>

    <section class="admin-panel">
        <h2>Administración de roles</h2>
        <p>Para asignar o cambiar un rol, entra en <a href="{{ route('admin.usuarios') }}">Usuarios</a>. Solo las cuentas con rol administrador pueden entrar a este panel. No te puedes quitar tu propio rol de administrador desde la interfaz.</p>
        <p class="admin-muted">Recomendación: limita las cuentas administradoras a personal autorizado y utiliza contraseñas únicas y robustas.</p>
    </section>
@endsection
