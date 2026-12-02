<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta property="csp-nonce" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    <title>@yield('title', 'Panel del director') · Protección Animal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/p_animal.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['public/css/app.css', 'public/css/citizen.css', 'public/css/profile.css', 'public/css/director.css', 'public/css/inline-migrations.css', 'public/js/app.js', 'public/js/citizen.js'])
</head>
<body>
<div class="portal-shell director-shell" id="portalShell">
    @include('common.sidebar')

    <div class="portal-main">
        @include('common.topbar')

        <main class="portal-content">
            @if(session('status'))<div class="flash-success">{{ session('status') }}</div>@endif
            @if($errors->any() && ! in_array(old('profile_form'), ['email', 'password'], true))<div class="flash-error">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
        <footer class="portal-footer">Dirección de Protección Animal · Alcaldía del Municipio Carrizal <span>Gestión institucional</span></footer>
    </div>
</div>

@include('common.notifications-drawer')

</body>
</html>
