@extends($layout)

@section($section)
    <div class="page-heading">
        <div>
            <span class="eyebrow">CUENTA Y SEGURIDAD</span>
            <h1>Administrar perfil</h1>
            <p>Administra tus datos personales, accesos y preferencias.</p>
        </div>
    </div>

    <div class="profile-page-grid">
        <aside class="panel-card profile-personal-card">
            <span class="eyebrow">INFORMACIÓN PERSONAL</span>
            <div class="profile-personal-heading">
                <span class="avatar avatar-large">
                    {{ mb_strtoupper(mb_substr(auth()->user()->nombre, 0, 1).mb_substr(auth()->user()->apellido, 0, 1)) }}
                </span>
                <div>
                    <h2>{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</h2>
                    <span>{{ $roleLabel }}</span>
                </div>
            </div>
            <dl class="profile-personal-list">
                <div><dt>Nombre</dt><dd>{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</dd></div>
                <div><dt>Cédula</dt><dd>{{ auth()->user()->cedula ?: 'No registrada' }}</dd></div>
                <div><dt>Correo electrónico</dt><dd>{{ auth()->user()->email }}</dd></div>
                <div><dt>Teléfono</dt><dd>{{ auth()->user()->telefono ?: 'No registrado' }}</dd></div>
            </dl>
            @if ($prefix === 'admin')
                <details class="profile-edit-details">
                    <summary class="btn-secondary">Editar datos personales</summary>
                    <form method="POST" action="{{ route('admin.perfil.update') }}" class="profile-edit-form">
                        @csrf
                        @method('PATCH')
                        <label class="profile-field-label" for="profileName">Nombre</label>
                        <input class="profile-text-input" id="profileName" name="nombre" maxlength="80"
                            value="{{ old('nombre', auth()->user()->nombre) }}" required>
                        <label class="profile-field-label" for="profileLastName">Apellido</label>
                        <input class="profile-text-input" id="profileLastName" name="apellido" maxlength="80"
                            value="{{ old('apellido', auth()->user()->apellido) }}" required>
                        <label class="profile-field-label" for="profilePhone">Teléfono</label>
                        <input class="profile-text-input" id="profilePhone" name="telefono" type="tel"
                            inputmode="numeric" pattern="04[0-9]{9}" maxlength="11"
                            value="{{ old('telefono', auth()->user()->telefono) }}">
                        <button class="btn-primary profile-action-button" type="submit">Guardar datos</button>
                    </form>
                </details>
            @else
                <p class="muted profile-personal-note">Si necesitas corregir tus datos personales, comunícate con la administración.</p>
            @endif
        </aside>

        <div class="profile-settings-column">
            <section class="panel-card profile-option-card profile-email-card">
                <div class="section-heading">
                    <div>
                        <h2>Correo electrónico</h2>
                        <p>
                            @if (auth()->user()->pending_email)
                                Esperando confirmación de {{ auth()->user()->pending_email }}.
                            @else
                                Al cambiarlo, tendrás que verificar la nueva dirección.
                            @endif
                        </p>
                    </div>
                    <span class="profile-option-icon" aria-hidden="true">@</span>
                </div>
                <button class="btn-secondary profile-action-button" type="button" data-dialog-open="changeEmailModal">
                    {{ auth()->user()->pending_email ? 'Ver estado del cambio' : 'Cambiar correo electrónico' }}
                </button>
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
                        <p>Navegadores y dispositivos con una sesión abierta.</p>
                    </div>
                    <span class="profile-option-icon" aria-hidden="true">⌁</span>
                </div>
                @foreach ($devices as $device)
                    <div class="profile-device-row{{ ! $device['is_current'] && count($devices) > 1 ? ' has-action' : '' }}">
                        <button class="profile-device-trigger" type="button" aria-label="Opciones de {{ $device['name'] }}">
                            <span class="profile-device-icon" aria-hidden="true">▣</span>
                            <span class="profile-device-copy">
                                <strong>{{ $device['name'] }}{{ $device['is_current'] ? ' · Este dispositivo' : '' }}</strong>
                            </span>
                        </button>
                        @if (! $device['is_current'] && count($devices) > 1)
                            <form method="POST" action="{{ route($prefix.'.perfil.dispositivos.destroy', $device['id']) }}"
                                class="profile-device-action">
                                @csrf
                                @method('DELETE')
                                <button class="profile-device-close" type="submit" aria-label="Cerrar sesión en {{ $device['name'] }}">
                                    Cerrar sesión
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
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
    </div>

    <dialog class="profile-dialog" id="changeEmailModal" aria-labelledby="changeEmailTitle"
        @if (old('profile_form') === 'email' || auth()->user()->pending_email || session('email_change_pending') || session('email_change_complete')) data-open-on-load @endif>
        <div class="profile-dialog-form">
            @if (session('email_change_complete'))
                <button class="profile-dialog-close" type="button" aria-label="Cerrar" data-dialog-close>×</button>
                <span class="eyebrow">CORREO CONFIRMADO</span>
                <h2 id="changeEmailTitle">Actualización exitosa</h2>
                <p class="muted">Tu correo electrónico fue actualizado correctamente. Ya puedes continuar usando tu cuenta.</p>
                <button class="btn-primary profile-action-button" type="button" data-dialog-close>Listo</button>
            @elseif (auth()->user()->pending_email || session('email_change_pending'))
                <button class="profile-dialog-close" type="button" aria-label="Cerrar" data-dialog-close>×</button>
                <span class="eyebrow">CONFIRMACIÓN PENDIENTE</span>
                <h2 id="changeEmailTitle">Confirma tu nuevo correo</h2>
                <p class="muted">Enviamos un enlace a <strong>{{ auth()->user()->pending_email }}</strong>. Confírmalo para completar el cambio. Tu correo actual no cambiará hasta verificarlo.</p>
                @if (session('email_change_resent'))
                    <p class="profile-modal-success" role="status">Reenviamos el correo de confirmación.</p>
                @endif
                <form method="POST" action="{{ route($prefix.'.perfil.correo.reenviar') }}">
                    @csrf
                    <button class="btn-primary profile-action-button" type="submit">Reenviar correo</button>
                </form>
            @else
        <form method="POST" action="{{ route($prefix.'.perfil.correo') }}" class="profile-dialog-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="profile_form" value="email">
            <button class="profile-dialog-close" type="button" aria-label="Cerrar" data-dialog-close>×</button>
            <span class="eyebrow">SEGURIDAD DE LA CUENTA</span>
            <h2 id="changeEmailTitle">Cambiar correo electrónico</h2>
            @if (old('profile_form') === 'email')
                @foreach (['email', 'current_password'] as $field)
                    @foreach ($errors->get($field) as $message)
                        <p class="profile-modal-error" role="alert">{{ $message }}</p>
                    @endforeach
                @endforeach
            @endif
            <label class="profile-field-label" for="profileEmail">Nuevo correo electrónico</label>
            <input class="profile-text-input" id="profileEmail" type="email" name="email" required
                autocomplete="email" autocapitalize="none" maxlength="255"
                value="{{ old('profile_form') === 'email' ? old('email') : '' }}">
            <label class="profile-field-label" for="emailCurrentPassword">Contraseña actual</label>
            <input class="profile-text-input" id="emailCurrentPassword" type="password" name="current_password"
                required autocomplete="current-password">
            <p class="muted">Enviaremos un enlace de verificación a la nueva dirección.</p>
            <button class="btn-primary profile-action-button" type="submit">Actualizar correo</button>
        </form>
            @endif
        </div>
    </dialog>

    <dialog class="profile-dialog" id="changePasswordModal" aria-labelledby="changePasswordTitle"
        @if (old('profile_form') === 'password') data-open-on-load @endif>
        <form method="POST" action="{{ route($prefix.'.perfil.contrasena') }}" class="profile-dialog-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="profile_form" value="password">
            <button class="profile-dialog-close" type="button" aria-label="Cerrar" data-dialog-close>×</button>
            <span class="eyebrow">SEGURIDAD DE LA CUENTA</span>
            <h2 id="changePasswordTitle">Cambiar contraseña</h2>
            @if (old('profile_form') === 'password')
                @foreach ($errors->all() as $message)
                    <p class="profile-modal-error" role="alert">{{ $message }}</p>
                @endforeach
            @endif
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
