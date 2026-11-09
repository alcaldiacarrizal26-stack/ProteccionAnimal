@extends('layouts.app')

@section('title', 'Iniciar sesión')

@section('body')
<main class="auth-page">
    <div class="auth-shell">
        <div class="auth-art">
            <div class="auth-logos">
                <img
                    class="auth-logo auth-logo-animal"
                    src="{{ asset('images/p_animal.png') }}"
                    alt="Dirección de Protección Animal"
                >

                <span class="auth-logo-divider" aria-hidden="true"></span>

                <img
                    class="auth-logo auth-logo-alcaldia"
                    src="{{ asset('images/carrizal.png') }}"
                    alt="Alcaldía de Carrizal"
                >
            </div>

            <div class="auth-art-copy">
                <span class="eyebrow">Cuidar también es proteger</span>

                <h1>
                    Qué bueno<br>
                    tenerte <em>de vuelta.</em>
                </h1>

                <p>
                    Continúa formando parte de una comunidad que trabaja
                    por el bienestar animal.
                </p>
            </div>

            <img
                class="auth-animal"
                src="{{ asset('images/animal1.webp') }}"
                alt="Un perro feliz"
            >

            <span class="auth-art-caption">
                Pequeñas acciones, grandes cambios.
            </span>
        </div>

        <div class="auth-form-wrap">
            <div class="auth-form-head">
                <h2>Iniciar sesión</h2>
                <p>Ingresa tus datos para continuar.</p>
            </div>

            @if (session('status'))
                <div class="alert-success" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('login') }}"
                class="auth-form"
            >
                @csrf

                <label for="email">Correo electrónico</label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="tunombre@correo.com"
                    autocomplete="email"
                    autocapitalize="none"
                    required
                    autofocus
                >

                <label for="password">Contraseña</label>

                <div class="password-field">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Ingresa tu contraseña"
                        autocomplete="current-password"
                        data-password-input
                        required
                    >

                    <button
                        type="button"
                        data-password-toggle="password"
                        aria-label="Mostrar contraseña"
                    >
                        ◉
                    </button>
                </div>

                <div class="form-options">
                    <label class="check-label">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                        >
                        <span>Recordarme</span>
                    </label>

                    <a href="{{ route('password.request') }}">
                        ¿Olvidaste tu contraseña?
                    </a>
                </div>

                <button
                    class="btn btn-primary btn-full"
                    type="submit"
                >
                    Entrar a mi cuenta <span>↗</span>
                </button>
            </form>

            <div class="auth-divider">
                <span></span>
                o continúa con
                <span></span>
            </div>

            <a
                class="google-btn"
                href="{{ route('google.redirect') }}"
            >
                <svg class="google-g" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.72 1.22 9.21 3.22l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/>
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.92c-.58 2.96-2.26 5.48-4.76 7.18l7.73 6c4.51-4.18 7.09-10.33 7.09-17.65Z"/>
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.15 15.89-5.8l-7.73-6c-2.15 1.45-4.9 2.3-8.16 2.3-6.26 0-11.57-4.22-13.48-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/>
                    <path fill="#FBBC05" d="M2.56 13.22C.93 16.43 0 20.07 0 24s.93 7.57 2.56 10.78l7.98-6.19C10.06 27.15 9.5 25.64 9.5 24s.56-3.15 1.04-4.59l-7.98-6.19Z"/>
                </svg>
                Continuar con Google
            </a>

            <p class="auth-switch">
                ¿Todavía no tienes una cuenta?
                <a href="{{ route('register') }}">Regístrate aquí</a>
            </p>

            <p class="auth-legal">
                Al continuar aceptas nuestras políticas de privacidad
                y términos de uso.
            </p>
        </div>
    </div>
</main>
@endsection