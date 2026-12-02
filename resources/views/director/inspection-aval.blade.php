<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Notificación de inspección {{ $item->numero_solicitud }}</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        body{font-family:Arial,sans-serif;color:#1d2939;margin:0;background:#f3f5f7}
        .sheet{max-width:850px;margin:24px auto;padding:56px;background:white;line-height:1.8;box-shadow:0 2px 12px #0001}
        .head{text-align:center;margin-bottom:36px}
        .head h1{font-size:18px}
        .actions{text-align:center;margin:20px}
        .btn{border:0;border-radius:8px;padding:12px 18px;background:#17834c;color:#fff;cursor:pointer}
        @media print{body{background:#fff}.sheet{margin:0;max-width:none;box-shadow:none;padding:25mm}.actions{display:none}}
    </style>
</head>
<body>
    <div class="actions"><button class="btn" data-print>Imprimir / Guardar PDF</button></div>
    <main class="sheet">
        <header class="head">
            <strong>ALCALDÍA DEL MUNICIPIO CARRIZAL</strong><br>
            <strong>DIRECCIÓN DE PROTECCIÓN ANIMAL</strong>
            <h1>NOTIFICACIÓN DE INSPECCIÓN DE LOCAL</h1>
            <b>{{ $item->numero_solicitud }}</b>
        </header>
        <p>
            Tras la revisión de la documentación consignada, la Dirección de Protección Animal de la Alcaldía del Municipio Carrizal,
            conforme al artículo <strong>12 de la Ley para la Protección de la Fauna Doméstica Libre y en Cautiverio</strong> y en
            concordancia con el marco procedimental de la
            <strong>Ordenanza para la Protección de los Animales del Municipio Carrizal</strong>, por medio de la presente APRUEBA la
            solicitud de inspeccion_local presentada por
            <strong>{{ trim(($item->user?->nombre ?? '').' '.($item->user?->apellido ?? '')) }}</strong>,
            titular de la cédula N.º <strong>{{ $item->user?->cedula ?: '________________' }}</strong>,
            Número de la solicitud <strong>{{ $item->numero_solicitud }}</strong>.
        </p>
        <p>
            La actividad autorizada se realizará el día
            <strong>{{ \Illuminate\Support\Carbon::parse(data_get($item->datos,'fecha_inspeccion'))->translatedFormat('d \d\e F \d\e Y') }}</strong>,
            a las <strong>{{ \Illuminate\Support\Carbon::createFromFormat('H:i',data_get($item->datos,'hora_inspeccion'))->format('g:i a') }}</strong>,
            en <strong>{{ data_get($item->datos,'direccion_local',data_get($item->datos,'direccion',data_get($item->datos,'lugar','Dirección consignada en la solicitud'))) }}</strong>,
            y estará sujeta a las condiciones establecidas por la autoridad competente.
        </p>
        <p>Se expide el presente aval en Carrizal, a los {{ now()->format('d') }} días del mes de {{ now()->translatedFormat('F') }} de {{ now()->format('Y') }}.</p>
        <p><strong>Dirección de Protección Animal</strong><br>Alcaldía del Municipio Carrizal</p>
    </main>
</body>
</html>
