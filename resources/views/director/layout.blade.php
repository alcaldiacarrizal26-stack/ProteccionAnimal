<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel del director') · Protección Animal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/p_animal.png') }}">
    <link rel="stylesheet" href="{{ asset('css/citizen.css') }}">
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/director.css') }}">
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

<script src="{{ asset('js/citizen.js') }}" defer></script>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
