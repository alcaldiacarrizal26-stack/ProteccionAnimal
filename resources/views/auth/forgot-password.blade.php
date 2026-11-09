@extends('layouts.app')

@section('title', 'Recuperar contraseña')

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

                <h1>
                    Recupera el<br>
                    acceso a tu <em>cuenta.</em>
                </h1>

                <p>
                    Te enviaremos un enlace seguro para que puedas
                    crear una nueva contraseña.
                </p>
            </div>

            <img
                class="auth-animal"
                src="{{ asset('images/animal1.webp') }}"
                alt="Perro"
            >

            <span class="auth-art-caption">
                Siempre hay una forma de volver.
            </span>
        </div>

        <div class="auth-form-wrap">

            <div class="auth-form-head">
                <span class="auth-symbol">✉</span>
                <span class="eyebrow">Recuperación de acceso</span>

                <h2>¿Olvidaste tu contraseña?</h2>

                <p>
                    Introduce el correo asociado a tu cuenta.
                </p>
            </div>

            @if (session('status'))
                <div class="alert-success">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('password.email') }}"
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

                <button
                    class="btn btn-primary btn-full"
                    type="submit"
                >
                    Enviar enlace de recuperación <span>↗</span>
                </button>
            </form>

            <p class="auth-switch">
                <a href="{{ route('login') }}">
                    ← Volver a iniciar sesión
                </a>
            </p>

        </div>
    </div>
</main>
@endsection