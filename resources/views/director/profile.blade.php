@extends('director.layout')

@section('title', 'Administrar perfil')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">CUENTA Y SEGURIDAD</span>
        <h1>Administrar perfil</h1>
        <p>Actualiza las credenciales de tu cuenta.</p>
    </div>
</div>

@if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="content-grid">
    <section class="panel-card form-card">
        <h2>Datos de la cuenta</h2>
        <div class="profile-readonly">
            <span class="avatar avatar-large">{{ mb_strtoupper(mb_substr(auth()->user()->nombre, 0, 1).mb_substr(auth()->user()->apellido, 0, 1)) }}</span>
            <div><strong>{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</strong><small>{{ auth()->user()->cedula ?: 'Cédula no registrada' }}</small><small>Rol: Director/a</small></div>
        </div>
        <label>Correo actual<input value="{{ auth()->user()->email }}" disabled></label>
        <p class="muted small">Para cambiar el correo o la contraseña utiliza los formularios correspondientes.</p>
    </section>

    <form class="panel-card form-card" method="POST" action="{{ route('director.perfil.correo') }}">
        @csrf @method('PUT')
        <h2>Actualizar correo</h2>
        <label>Nuevo correo electrónico *<input type="email" name="email" required autocomplete="email" autocapitalize="none" maxlength="255" value="{{ old('email', auth()->user()->email) }}"></label>
        <label>Contraseña actual *<input type="password" name="current_password" required autocomplete="current-password"></label>
        <button class="btn-primary" type="submit">Actualizar correo</button>
        <p class="muted small">Se enviará una verificación al nuevo correo electrónico.</p>
    </form>

    <form class="panel-card form-card" method="POST" action="{{ route('director.perfil.contrasena') }}">
        @csrf @method('PUT')
        <h2>Cambiar contraseña</h2>
        <label>Contraseña actual *<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>Nueva contraseña *<input type="password" name="password" required minlength="10" autocomplete="new-password"><small>Mínimo 10 caracteres, mayúsculas, minúsculas, número y símbolo.</small></label>
        <label>Confirmar nueva contraseña *<input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password"></label>
        <button class="btn-primary" type="submit">Cambiar contraseña</button>
    </form>

</div>
@endsection
