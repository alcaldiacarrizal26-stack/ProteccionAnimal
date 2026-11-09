@extends('layouts.app')

@section('title', 'Verifica tu correo')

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
                <span class="eyebrow">Un paso más</span>

                <h1>
                    Confirma tu<br>
                    correo y sigue<br>
                    <em>haciendo el bien.</em>
                </h1>

                <p>
                    Verificar tu correo ayuda a mantener segura nuestra comunidad.
                </p>
            </div>

            <img
                class="auth-animal"
                src="{{ asset('images/animal1.webp') }}"
                alt="Perro"
            >

            <span class="auth-art-caption">
                Gracias por ser parte de Carrizal.
            </span>
        </div>

        <div class="auth-form-wrap">
            <div class="auth-form-head">
                <span class="auth-symbol">✉</span>
                <span class="eyebrow">Verificación de correo</span>
                <h2>Revisa tu bandeja de entrada</h2>
                <p>
                    Te enviamos un enlace de verificación. Abre el correo y pulsa
                    el enlace para activar tu cuenta. Si no lo ves, revisa la
                    carpeta de spam.
                </p>
            </div>

            @if (session('status') === 'verification-link-sent')
                <div class="alert-success">
                    Enviamos un nuevo enlace de verificación a tu correo.
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('verification.send') }}"
                class="auth-form"
            >
                @csrf
                <button class="btn btn-primary btn-full" type="submit">
                    Reenviar correo de verificación <span>↗</span>
                </button>
            </form>

            <form
                method="POST"
                action="{{ route('logout') }}"
                class="auth-form logout-form"
            >
                @csrf
                <button class="text-link" type="submit">Cerrar sesión</button>
            </form>
        </div>
    </div>
</main>
@endsection
