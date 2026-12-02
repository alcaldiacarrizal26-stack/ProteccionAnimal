@props(['portal' => 'base'])
@php
    $assets = match ($portal) {
        'base' => ['resources/css/app.css', 'resources/css/inline-migrations.css', 'resources/js/app.js'],
        'citizen' => ['resources/css/app.css', 'resources/css/citizen.css', 'resources/css/profile.css', 'resources/css/inline-migrations.css', 'resources/js/app.js', 'resources/js/citizen.js'],
        'admin' => ['resources/css/app.css', 'resources/css/citizen.css', 'resources/css/profile.css', 'resources/css/admin.css', 'resources/css/inline-migrations.css', 'resources/js/app.js', 'resources/js/citizen.js'],
        'director' => ['resources/css/app.css', 'resources/css/citizen.css', 'resources/css/profile.css', 'resources/css/director.css', 'resources/css/inline-migrations.css', 'resources/js/app.js', 'resources/js/citizen.js'],
        default => throw new InvalidArgumentException('Portal de assets desconocido.'),
    };
@endphp
@vite($assets)
