@extends('admin.layout')

@section('admin-content')
<div class="admin-head">
    <div>
        <h1>Nuevo usuario</h1>
        <div class="admin-muted">Crea una cuenta y asigna su rol institucional.</div>
    </div>
    <a class="admin-btn alt" href="{{ route('admin.usuarios') }}">Volver a usuarios</a>
</div>

@if ($errors->any())
    <div class="flash-error">{{ $errors->first() }}</div>
@endif

<section class="admin-panel">
    <form class="admin-form admin-user-form" method="POST" action="{{ route('admin.usuarios.store') }}">
        @csrf
        <label>Nombre *
            <input name="nombre" maxlength="80" value="{{ old('nombre') }}" required autocomplete="given-name">
        </label>
        <label>Apellido *
            <input name="apellido" maxlength="80" value="{{ old('apellido') }}" required autocomplete="family-name">
        </label>
        <label>Tipo de cédula *
            <select name="tipo_cedula" required>
                <option value="">Selecciona</option>
                <option value="V" @selected(old('tipo_cedula') === 'V')>V</option>
                <option value="E" @selected(old('tipo_cedula') === 'E')>E</option>
            </select>
        </label>
        <label>Número de cédula *
            <input name="numero_cedula" inputmode="numeric" pattern="[0-9]{1,8}" maxlength="8" value="{{ old('numero_cedula') }}" required>
        </label>
        <label>Correo electrónico *
            <input type="email" name="email" maxlength="255" value="{{ old('email') }}" required autocomplete="email" autocapitalize="none">
        </label>
        <label>Teléfono *
            <input name="telefono" type="tel" inputmode="numeric" pattern="04[0-9]{9}" maxlength="11" placeholder="04241111111" value="{{ old('telefono') }}" autocomplete="tel" required>
        </label>
        <label>Rol *
            <select name="role" required>
                @foreach (['ciudadano', 'director', 'administrador'] as $role)
                    <option value="{{ $role }}" @selected(old('role', 'ciudadano') === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
        </label>
        <label>Contraseña temporal *
            <input type="password" name="password" required autocomplete="new-password">
        </label>
        <label>Confirmar contraseña *
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <p class="admin-muted admin-user-password-note">Mínimo 10 caracteres, mayúsculas, minúsculas, números y símbolos. El usuario recibirá un correo para verificar la cuenta.</p>
        <div class="admin-user-form-actions">
            <button class="admin-btn" type="submit">Crear usuario</button>
        </div>
    </form>
</section>
@endsection
