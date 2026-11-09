@extends('admin.layout')

@section('admin-content')
<div class="admin-head">
    <div>
        <h1>Administrar perfil</h1>
        <div class="admin-muted">Actualiza tus datos y, si lo necesitas, tu contraseña.</div>
    </div>
</div>

@if ($errors->any())
    <div class="flash-error">{{ $errors->first() }}</div>
@endif

<div class="admin-grid2">
    <section class="admin-panel">
        <h2>Datos de la cuenta</h2>
        <form class="admin-form admin-user-form" method="POST" action="{{ route('admin.perfil.update') }}">
            @csrf
            @method('PATCH')
            <label>Nombre *
                <input name="nombre" maxlength="80" value="{{ old('nombre', $user->nombre) }}" required autocomplete="given-name">
            </label>
            <label>Apellido *
                <input name="apellido" maxlength="80" value="{{ old('apellido', $user->apellido) }}" required autocomplete="family-name">
            </label>
            <label>Teléfono
                <input name="telefono" type="tel" inputmode="numeric" pattern="04[0-9]{9}" maxlength="11" placeholder="04241111111" value="{{ old('telefono', $user->telefono) }}" autocomplete="tel">
            </label>
            <label>Correo
                <input value="{{ $user->email }}" disabled>
            </label>
            <label>Cédula
                <input value="{{ $user->cedula }}" disabled>
            </label>
            <div class="admin-user-form-actions"><button class="admin-btn" type="submit">Guardar perfil</button></div>
        </form>
    </section>

    <section class="admin-panel">
        <h2>Cambiar contraseña</h2>
        <form class="admin-form admin-user-form" method="POST" action="{{ route('admin.perfil.update') }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="nombre" value="{{ $user->nombre }}">
            <input type="hidden" name="apellido" value="{{ $user->apellido }}">
            <input type="hidden" name="telefono" value="{{ $user->telefono }}">
            <label>Contraseña actual *
                <input type="password" name="current_password" required autocomplete="current-password">
            </label>
            <label>Nueva contraseña *
                <input type="password" name="password" required autocomplete="new-password">
            </label>
            <label>Confirmar contraseña *
                <input type="password" name="password_confirmation" required autocomplete="new-password">
            </label>
            <p class="admin-muted admin-user-password-note">Mínimo 10 caracteres, mayúsculas, minúsculas, números y símbolos.</p>
            <div class="admin-user-form-actions"><button class="admin-btn" type="submit">Cambiar contraseña</button></div>
        </form>
    </section>
</div>
@endsection
