<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Documento de aprobación {{ $item->numero_solicitud }}</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        body{margin:0;background:#f1f4f2;color:#24332d;font:14px Arial,sans-serif}
        .toolbar{display:flex;justify-content:center;gap:12px;padding:16px;background:#fff}
        .toolbar a,.toolbar button{border:0;border-radius:7px;background:#16854a;color:#fff;padding:10px 16px;font-weight:700;text-decoration:none;cursor:pointer}
        .sheet{box-sizing:border-box;width:min(850px,calc(100% - 32px));min-height:900px;margin:24px auto;padding:56px;background:#fff;line-height:1.7;box-shadow:0 2px 12px #0001}
        header{text-align:center;border-bottom:2px solid #16854a;padding-bottom:20px}
        h1{text-align:center;margin:34px 0 8px;font-size:22px}
        .number{text-align:center;color:#53635c;font-weight:700}
        .details{margin-top:26px}
        .details div{padding:10px 4px;border-bottom:1px solid #e5ebe7;overflow-wrap:anywhere}
        .details strong{display:inline-block;min-width:220px}
        @media print{body{background:#fff}.toolbar{display:none}.sheet{width:auto;min-height:0;margin:0;padding:18mm;box-shadow:none}@page{size:A4;margin:0}}
        @media(max-width:600px){.sheet{padding:28px 20px}.details strong{display:block;min-width:0}}
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="Acciones del documento">
        <button type="button" data-print>Imprimir / Guardar PDF</button>
        @if (($audience ?? 'citizen') === 'director')
            <a href="{{ route('director.solicitudes.detalle',$item) }}">Volver al detalle</a>
        @else
            <a href="{{ route('ciudadano.solicitudes') }}">Volver a mis solicitudes</a>
        @endif
    </nav>
    <main class="sheet">
        <header>
            <strong>ALCALDÍA DEL MUNICIPIO CARRIZAL</strong><br>
            <strong>DIRECCIÓN DE PROTECCIÓN ANIMAL</strong>
        </header>
        <h1>
            {{ [
                'aval_esterilizacion' => 'AVAL PARA JORNADA DE ESTERILIZACIÓN',
                'exhibiciones_eventos' => 'AVAL O PERMISO PARA EXHIBICIONES Y EVENTOS',
                'establecimiento_comercial' => 'PERMISO PARA ESTABLECIMIENTO COMERCIAL DE FAUNA',
                'animales_peligrosos' => 'CERTIFICADO DE TENENCIA DE ANIMAL POTENCIALMENTE PELIGROSO',
                'inspeccion_local' => 'APROBACIÓN DE SOLICITUD DE INSPECCIÓN DE LOCAL',
            ][$item->tipo] ?? 'CONSTANCIA DE APROBACIÓN DE SOLICITUD' }}
        </h1>
        <div class="number">N.º {{ $item->numero_solicitud }}</div>
        <p>
            La Dirección de Protección Animal de la Alcaldía del Municipio Carrizal deja constancia de que la solicitud presentada por
            <strong>{{ trim(($item->user?->nombre ?? '').' '.($item->user?->apellido ?? '')) }}</strong>,
            titular de la cédula N.º <strong>{{ $item->user?->cedula ?: 'No registrada' }}</strong>,
            fue aprobada el <strong>{{ ($item->aprobado_at ?? $item->updated_at)?->format('d/m/Y') }}</strong>.
        </p>
        <section class="details" aria-label="Datos de la solicitud aprobada">
            <div><strong>Número de solicitud:</strong> {{ $item->numero_solicitud }}</div>
            <div><strong>Tipo de trámite:</strong> {{ str_replace('_',' ',ucfirst($item->tipo)) }}</div>
            <div><strong>Fecha de presentación:</strong> {{ $item->created_at?->format('d/m/Y') }}</div>
            @foreach (($item->datos ?? []) as $key => $value)
                <div>
                    <strong>{{ ucfirst(str_replace('_',' ',$key)) }}:</strong>
                    {{ is_array($value) ? implode(', ', $value) : $value }}
                </div>
            @endforeach
        </section>
        <p>
            Esta constancia corresponde al estado aprobado registrado por la Dirección. Los datos del trámite se reproducen según la solicitud y la decisión asentada en el sistema.
        </p>
    </main>
</body>
</html>
