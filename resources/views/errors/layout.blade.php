<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Error') · Protección Animal Carrizal</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#f5f8f7;color:#193b37;font:16px/1.6 system-ui,sans-serif}.error-card{width:min(560px,100%);padding:clamp(28px,6vw,56px);background:#fff;border:1px solid #e6eeeb;border-radius:22px;box-shadow:0 18px 60px #193b3712}.error-code{margin:0;color:#009688;font-size:clamp(48px,12vw,76px);font-weight:800;line-height:1}.error-card h1{margin:18px 0 8px;font-size:25px}.error-card p{color:#72817e}.error-card a{display:inline-block;margin-top:16px;padding:11px 17px;border-radius:9px;background:#009688;color:#fff;text-decoration:none;font-weight:700}
    </style>
</head>
<body>
    <main class="error-card">
        <p class="error-code">@yield('code', 'Error')</p>
        <h1>@yield('heading', 'No pudimos completar la solicitud')</h1>
        <p>@yield('message', 'Inténtalo de nuevo más tarde.')</p>
        <a href="{{ url('/') }}">Volver al inicio</a>
    </main>
</body>
</html>
