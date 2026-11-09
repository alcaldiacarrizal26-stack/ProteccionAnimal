@extends('layouts.app')

@section('title', 'Restablecer contraseña')

@section('body')
<main class="auth-page">
    <div class="auth-shell compact-auth">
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
                <span class="eyebrow">Un nuevo comienzo</span>

                <h1>
                    Protege tu<br>
                    cuenta con una<br>
                    <em>nueva clave.</em>
                </h1>

                <p>Elige una contraseña segura que solo tú conozcas.</p>
            </div>

            <img
                class="auth-animal"
                src="{{ asset('images/animal1.webp') }}"
                alt="Perro"
            >

            <span class="auth-art-caption">
                Tu seguridad también importa.
            </span>
        </div>

        <div class="auth-form-wrap">
            <a class="auth-back" href="{{ route('login') }}">
                ← Volver a iniciar sesión
            </a>

            <div class="auth-form-head">
                <span class="auth-symbol">✳</span>
                <span class="eyebrow">Último paso</span>
                <h2>Nueva contraseña</h2>
                <p>Completa los campos para restablecer el acceso.</p>
            </div>

            @if ($errors->any())
                <div class="alert-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('password.update') }}"
                class="auth-form"
            >
                @csrf

                <input
                    type="hidden"
                    name="token"
                    value="{{ $request->route('token') }}"
                >

                <label for="email">Correo electrónico</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $request->email) }}"
                    autocapitalize="none"
                    required
                >

                <label for="password">Nueva contraseña</label>
                <div class="password-field">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        minlength="10"
                        autocomplete="new-password"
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

                <div class="password-rules">
                    <div>✓ 10 caracteres, mayúscula, minúscula, número y símbolo</div>
                </div>

                <label for="password_confirmation">Confirmar contraseña</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    minlength="10"
                    autocomplete="new-password"
                    required
                >

                <button class="btn btn-primary btn-full" type="submit">
                    Guardar nueva contraseña <span>↗</span>
                </button>
            </form>
        </div>
    </div>
</main>
@endsection
