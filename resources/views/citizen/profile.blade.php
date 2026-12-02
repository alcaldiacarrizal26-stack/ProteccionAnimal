@extends('citizen.layout')

@section('title', 'Administrar perfil')

@section('portal-content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">CUENTA Y SEGURIDAD</span>
            <h1>Administrar perfil</h1>
            <p>Administra tus datos personales, accesos y preferencias.</p>
        </div>
    </div>

    <div class="profile-page-grid">
        <div class="profile-settings-column">
            <section class="panel-card profile-option-card">
                <div class="section-heading">
                    <div>
                        <h2>Correo electrónico</h2>
                        <p>Al cambiarlo, tendrás que verificar la nueva dirección.</p>
                    </div>
                    <span class="profile-option-icon" aria-hidden="true">@</span>
                </div>
                <form method="POST" action="{{ route('ciudadano.perfil.correo') }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="profile_form" value="email">
                    <label class="profile-field-label" for="profileEmail">Nuevo correo electrónico</label>
                    <input class="profile-text-input" id="profileEmail" type="email" name="email" required
                        autocomplete="email" autocapitalize="none" maxlength="255"
                        value="{{ old('profile_form') === 'email' ? old('email') : auth()->user()->email }}">
                    <label class="profile-field-label" for="emailCurrentPassword">Contraseña actual</label>
                    <input class="profile-text-input" id="emailCurrentPassword" type="password" name="current_password"
                        required autocomplete="current-password">
                    <button class="btn-primary profile-action-button" type="submit">Actualizar correo</button>
                </form>
            </section>

            <section class="panel-card profile-option-card profile-password-card">
                <div>
                    <h2>Contraseña</h2>
                    <p class="muted">Actualiza tu contraseña para mantener protegida la cuenta.</p>
                </div>
                <button class="btn-secondary profile-action-button" type="button" data-dialog-open="changePasswordModal">
                    Cambiar contraseña
                </button>
            </section>

            <section class="panel-card profile-option-card" id="profileDevices">
                <div class="section-heading">
                    <div>
                        <h2>Dispositivos conectados</h2>
                        <p>Sesiones abiertas recientemente en tu cuenta.</p>
                    </div>
                    <span class="profile-option-icon" aria-hidden="true">⌁</span>
                </div>
                @forelse ($devices as $device)
                    <div class="profile-device-row">
                        <span class="profile-device-icon" aria-hidden="true">▣</span>
                        <div class="profile-device-copy">
                            <strong>{{ $device->id === $currentSessionId ? 'Este dispositivo' : 'Sesión conectada' }}</strong>
                            <span>{{ $device->ip_address ?: 'Dirección IP no disponible' }}</span>
                            <small>{{ \Illuminate\Support\Str::limit($device->user_agent ?: 'Dispositivo no identificado', 100) }}</small>
                            <small>Actividad {{ \Illuminate\Support\Carbon::createFromTimestamp($device->last_activity)->diffForHumans() }}</small>
                        </div>
                    </div>
                @empty
                    <p class="muted">No hay otras sesiones registradas.</p>
                @endforelse
                @if (count($devices) > 1)
                    <form method="POST" action="{{ route('ciudadano.perfil.dispositivos.destroy') }}"
                        onsubmit="return confirm('¿Cerrar las demás sesiones conectadas?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-secondary profile-action-button" type="submit">Cerrar otras sesiones</button>
                    </form>
                @endif
            </section>

            <section class="panel-card profile-option-card profile-theme-card">
                <div>
                    <h2>Preferencia de tema</h2>
                    <p class="muted">Elige el aspecto del panel en este dispositivo.</p>
                </div>
                <button class="btn-secondary profile-action-button" type="button" data-theme-toggle-trigger>
                    Cambiar tema claro / oscuro
                </button>
            </section>
        </div>

        <aside class="panel-card profile-personal-card">
            <span class="eyebrow">INFORMACIÓN PERSONAL</span>
            <div class="profile-personal-heading">
                <span class="avatar avatar-large">
                    {{ mb_strtoupper(mb_substr(auth()->user()->nombre, 0, 1).mb_substr(auth()->user()->apellido, 0, 1)) }}
                </span>
                <div>
                    <h2>{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</h2>
                    <span>Ciudadano/a</span>
                </div>
            </div>
            <dl class="profile-personal-list">
                <div>
                    <dt>Nombre</dt>
                    <dd>{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</dd>
                </div>
                <div>
                    <dt>Cédula</dt>
                    <dd>{{ auth()->user()->cedula ?: 'No registrada' }}</dd>
                </div>
                <div>
                    <dt>Correo electrónico</dt>
                    <dd>{{ auth()->user()->email }}</dd>
                </div>
                <div>
                    <dt>Teléfono</dt>
                    <dd>{{ auth()->user()->telefono ?: 'No registrado' }}</dd>
                </div>
            </dl>
            <p class="muted profile-personal-note">Si necesitas corregir tus datos personales, comunícate con la administración.</p>
        </aside>
    </div>

    <dialog class="profile-dialog" id="changePasswordModal"
        aria-labelledby="changePasswordTitle" @if (old('profile_form') === 'password') data-open-on-load @endif>
        <form method="POST" action="{{ route('ciudadano.perfil.contrasena') }}" class="profile-dialog-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="profile_form" value="password">
            <button class="profile-dialog-close" type="button" aria-label="Cerrar" data-dialog-close>×</button>
            <span class="eyebrow">SEGURIDAD DE LA CUENTA</span>
            <h2 id="changePasswordTitle">Cambiar contraseña</h2>
            <label class="profile-field-label" for="passwordCurrent">Contraseña actual</label>
            <input class="profile-text-input" id="passwordCurrent" type="password" name="current_password" required
                autocomplete="current-password">
            <label class="profile-field-label" for="passwordNew">Nueva contraseña</label>
            <input class="profile-text-input" id="passwordNew" type="password" name="password" required minlength="10"
                autocomplete="new-password">
            <small class="muted">Mínimo 10 caracteres, mayúsculas, minúsculas, número y símbolo.</small>
            <label class="profile-field-label" for="passwordConfirm">Confirmar nueva contraseña</label>
            <input class="profile-text-input" id="passwordConfirm" type="password" name="password_confirmation" required
                minlength="10" autocomplete="new-password">
            <button class="btn-primary profile-action-button" type="submit">Guardar contraseña</button>
        </form>
    </dialog>
@endsection
