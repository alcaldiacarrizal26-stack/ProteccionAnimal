@php
    $data = $citizenRequest->datos ?? [];
    $owner = $citizenRequest->user;
    $ownerName = trim(($owner->nombre ?? '').' '.($owner->apellido ?? ''));
    $labels = [
        'nombre_evento' => 'Nombre de la actividad',
        'tipo_evento' => 'Tipo de evento',
        'descripcion_evento' => 'Descripción de la actividad',
        'fecha_evento' => 'Fecha del evento',
        'hora_evento' => 'Hora',
        'lugar_evento' => 'Lugar',
        'telefono_responsable' => 'Teléfono del responsable',
        'cantidad_animales' => 'Cantidad estimada de animales',
        'medidas_bienestar' => 'Medidas de bienestar animal',
        'empresa' => 'Empresa o razón social',
        'rif_empresa' => 'RIF',
        'tipo_establecimiento' => 'Tipo de establecimiento',
        'calle' => 'Calle o avenida',
        'edificio' => 'Edificio o centro comercial',
        'numero_local' => 'Número o nombre del local',
        'parroquia' => 'Parroquia',
        'referencia' => 'Puntos de referencia',
        'responsable_nombre' => 'Nombre del responsable',
        'responsable_apellido' => 'Apellido del responsable',
        'responsable_cedula' => 'Cédula del responsable',
        'telefono_principal' => 'Teléfono principal',
        'ocupacion' => 'Condición de ocupación',
        'disposicion_desechos' => 'Disposición de desechos',
        'limpieza' => 'Mantenimiento y limpieza',
        'control_plagas' => 'Control de plagas',
        'animal_nombre' => 'Nombre del animal',
        'especie' => 'Especie',
        'raza' => 'Raza',
        'sexo' => 'Sexo',
        'edad' => 'Edad',
        'color' => 'Color',
        'microchip' => 'Microchip o identificación',
        'direccion' => 'Dirección de residencia',
        'medidas_seguridad' => 'Medidas de seguridad',
        'motivo_tenencia' => 'Motivo de la tenencia',
        'telefono_propietario' => 'Teléfono del propietario',
        'motivo' => 'Motivo de la jornada',
        'fecha_jornada' => 'Fecha de realización',
        'horario' => 'Horario',
        'animales_estimados' => 'Animales estimados',
        'cupos_comunitarios' => 'Cupos para animales comunitarios',
        'telefono' => 'Teléfono de coordinación',
        'medico_nombre' => 'Nombre del médico veterinario',
        'medico_apellido' => 'Apellido del médico veterinario',
        'medico_cedula' => 'Cédula del médico veterinario',
    ];
    $fecha = ($citizenRequest->created_at ?? now())->format('d/m/Y');
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width">
    <title>Solicitud {{ $citizenRequest->numero_solicitud }}</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        body{font:14px/1.45 Arial,Helvetica,sans-serif;color:#111;margin:0;background:#eee}
        .toolbar{padding:14px;text-align:center;background:#fff;position:sticky;top:0}
        .toolbar button,.toolbar a{padding:10px 16px;border:0;border-radius:7px;background:#16a34a;color:#fff;text-decoration:none;cursor:pointer;margin:0 5px}
        .sheet{width:210mm;min-height:297mm;margin:18px auto;background:#fff;padding:14mm 15mm;box-sizing:border-box}
        .head{display:flex;align-items:center;gap:14px}
        .head .logo-pa{height:62px;width:auto}
        .head .divider{width:1px;height:56px;background:#9bd4ae}
        .head .logo-ca{height:48px;width:auto}
        .head .num{margin-left:auto;font-weight:bold;align-self:flex-start;padding-top:18px;text-align:right}
        .org{font-size:12px;margin:14px 0 8px}
        .rule{height:4px;background:#1faa59;margin-bottom:26px}
        h1{text-align:center;font-size:18px;margin:0 0 18px}
        .date{text-align:right;font-weight:bold;margin:0 0 14px}
        .section{font-weight:bold;text-transform:uppercase;margin:22px 0 12px}
        .line{font-weight:bold;margin:7px 0;overflow-wrap:anywhere}
        .line span{font-weight:normal}
        .foot{margin-top:40px;font-size:10px;color:#666}
        .document-preview{display:block;width:100%;height:215mm;border:0;margin-top:16px;object-fit:contain}
        .image-preview{height:auto;max-height:220mm}
        p{margin:0 0 14px}
        @media print{
            body{background:#fff}
            .toolbar{display:none}
            .sheet{margin:0;width:auto;min-height:auto;padding:0;page-break-after:always;break-after:page}
            .sheet:last-child{page-break-after:auto;break-after:auto}
            @page{size:A4;margin:14mm 15mm}
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button data-print>Descargar / imprimir PDF</button>
        <a href="{{ route('ciudadano.solicitudes') }}">Volver al listado</a>
        <small>En el diálogo elige “Guardar como PDF”.</small>
    </div>

    <article class="sheet">
        <header>
            <div class="head">
                <img class="logo-pa" src="{{ asset('images/p_animal.png') }}" alt="Dirección de Protección Animal">
                <span class="divider"></span>
                <img class="logo-ca" src="{{ asset('images/carrizal.png') }}" alt="Alcaldía de Carrizal">
                <div class="num">N.º {{ $citizenRequest->numero_solicitud }}</div>
            </div>
            <div class="org"><strong>Alcaldía del Municipio Carrizal</strong> - Dirección de Protección Animal</div>
            <div class="rule"></div>
        </header>

        <h1>Planilla de solicitud ciudadana</h1>
        <div class="date">Fecha de solicitud: {{ $fecha }}</div>

        <div class="section">Datos del trámite</div>
        <div class="line">Tipo de solicitud: <span>{{ $citizenRequest->requestType?->nombre ?? 'No especificado' }}</span></div>
        <div class="line">Estado: <span>{{ $citizenRequest->requestStatus?->nombre ?? 'No especificado' }}</span></div>

        <div class="section">Datos de la persona solicitante</div>
        <div class="line">Nombre y apellido: <span>{{ $ownerName ?: 'No registrado' }}</span></div>
        <div class="line">Cédula: <span>{{ $owner->cedula ?: 'No registrada' }}</span></div>
        <div class="line">Correo electrónico: <span>{{ $owner->email }}</span></div>
        <div class="line">Teléfono: <span>{{ $owner->telefono ?: 'No registrado' }}</span></div>

        <div class="section">Información suministrada</div>
        @forelse($data as $key => $value)
            @continue(in_array($key, ['fecha_inspeccion', 'hora_inspeccion', 'inspeccion_realizada', 'fecha_cita', 'hora_cita'], true))
            <div class="line">
                {{ $labels[$key] ?? ucfirst(str_replace('_', ' ', $key)) }}:
                <span>{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</span>
            </div>
        @empty
            <p>No hay datos adicionales registrados.</p>
        @endforelse

        <p class="foot">Documento generado desde el Portal Ciudadano · {{ now()->format('d/m/Y H:i') }}</p>
    </article>

    @foreach ($documents as $document)
        <article class="sheet">
            <header>
                <div class="head">
                    <img class="logo-pa" src="{{ asset('images/p_animal.png') }}" alt="Dirección de Protección Animal">
                    <span class="divider"></span>
                    <img class="logo-ca" src="{{ asset('images/carrizal.png') }}" alt="Alcaldía de Carrizal">
                    <div class="num">Anexo {{ $loop->iteration }} / {{ count($documents) }}</div>
                </div>
                <div class="org"><strong>Alcaldía del Municipio Carrizal</strong> - Dirección de Protección Animal</div>
                <div class="rule"></div>
            </header>

            <h1>{{ $document['title'] }}</h1>
            <p>Documento adjuntado para la solicitud {{ $citizenRequest->numero_solicitud }}.</p>

            @if (str_starts_with($document['mime'], 'image/'))
                <img class="document-preview image-preview" src="{{ $document['url'] }}" alt="{{ $document['title'] }}">
            @elseif ($document['mime'] === 'application/pdf')
                <iframe class="document-preview" src="{{ $document['url'] }}#toolbar=0&navpanes=0&scrollbar=0&view=FitH" title="{{ $document['title'] }}"></iframe>
            @else
                <p>No se puede previsualizar el formato adjunto.</p>
            @endif
        </article>
    @endforeach
</body>
</html>
