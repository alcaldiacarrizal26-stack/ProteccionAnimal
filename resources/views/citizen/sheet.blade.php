@php
    $owner = $animal->user;
    $ownerName = trim(($owner->nombre ?? '').' '.($owner->apellido ?? ''));
    $fecha = ($animal->created_at ?? now())->format('d/m/Y');
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width">
    <title>Planilla {{ $animal->numero_planilla }}</title>
    <style>
        body{font:14px/1.35 Arial,Helvetica,sans-serif;color:#111;margin:0;background:#eee}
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
        .section{font-weight:bold;text-transform:uppercase;margin:16px 0 18px}
        .data{display:flow-root}
        .photo{float:right;width:62mm;height:56mm;border:1px solid #1d3b6f;border-radius:14mm;overflow:hidden;margin:-2px 0 12px 16px;background:#e8eef6}
        .photo img{width:100%;height:100%;object-fit:cover;display:block}
        .line{font-weight:bold;margin:4px 0;overflow-wrap:anywhere}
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
        <button onclick="window.print()">Descargar / imprimir PDF</button>
        <a href="{{ route('ciudadano.animales') }}">Volver al listado</a>
        <small>En el diálogo elige “Guardar como PDF”.</small>
    </div>

    <article class="sheet">
        <header>
            <div class="head">
                <img class="logo-pa" src="{{ asset('images/p_animal.png') }}" alt="Dirección de Protección Animal">
                <span class="divider"></span>
                <img class="logo-ca" src="{{ asset('images/carrizal.png') }}" alt="Alcaldía de Carrizal">
                <div class="num">N° {{ $animal->numero_planilla }}</div>
            </div>
            <div class="org"><strong>Alcaldía del Municipio Carrizal</strong> - Dirección de Protección Animal</div>
            <div class="rule"></div>
        </header>

        <h1>Planilla de Registro de Animal Particular</h1>
        <div class="date">Fecha: {{ $fecha }}</div>

        <div class="section">Datos del animal</div>
        <div class="data">
            <div class="photo">
                <img src="{{ route('ciudadano.animales.archivo', [$animal, 'foto']) }}" alt="Fotografía de {{ $animal->nombre }}">
            </div>
            <div class="line">Nombre: <span>{{ $animal->nombre }}</span></div>
            <div class="line">Especie: <span>{{ $animal->especie }}</span></div>
            <div class="line">Raza: <span>{{ $animal->raza ?: 'No especificada' }}</span></div>
            <div class="line">Edad: <span>{{ $animal->edad_valor }} {{ $animal->edad_unidad }}</span></div>
            <div class="line">Sexo: <span>{{ $animal->sexo }}</span></div>
            <div class="line">Peso: <span>{{ number_format((float) $animal->peso_valor, 2) }} {{ $animal->peso_unidad }}</span></div>
            <div class="line">Color: <span>{{ $animal->color }}</span></div>
            <div class="line">Esterilizado: <span>{{ $animal->esterilizado ? 'Sí' : 'No' }}</span></div>
            <div class="line">Patologías / observaciones: <span>{{ $animal->patologias ?: 'Ninguna' }}</span></div>
            <div class="line">Dirección: <span>{{ $animal->direccion }}</span></div>
        </div>

        <div class="section" style="margin-top:28px">Control veterinario por parte de la Alcaldía</div>
        <p>Dirección de Protección Animal · Historial de servicios registrados por la Alcaldía.</p>
        <div class="line">Esterilización realizada por la Alcaldía: <span>{{ $animal->sterilizations->isNotEmpty() ? 'Sí' : 'No hay registro' }}</span></div>
        @forelse($animal->sterilizations as $control)
            <div class="line">Esterilización · Fecha: <span>{{ $control->sterilized_at?->format('d/m/Y') }} · Observaciones: {{ $control->notes ?: 'Sin observaciones' }}</span></div>
        @empty
        @endforelse
        <div class="line">Vacunación antirrábica registrada por la Alcaldía: <span>{{ $animal->rabiesVaccinations->isNotEmpty() ? 'Sí' : 'No hay registro' }}</span></div>
        @forelse($animal->rabiesVaccinations->sortByDesc('vaccinated_at') as $control)
            <div class="line">Vacuna: <span>{{ $control->vaccine_name }} · Fecha: {{ $control->vaccinated_at?->format('d/m/Y') }} · Jornada / entidad: {{ $control->health_entity }}</span></div>
        @empty
        @endforelse
        <div class="line">Atención médica veterinaria por la Alcaldía: <span>{{ $animal->veterinaryAttentions->isNotEmpty() ? 'Sí' : 'No hay registro' }}</span></div>
        @forelse($animal->veterinaryAttentions as $control)
            <div class="line">Atención · Fecha: <span>{{ $control->attended_at?->format('d/m/Y') }} · Motivo: {{ $control->reason }} · Veterinario: {{ $control->veterinarian }}</span></div>
            @if($control->diagnosis)<div class="line">Diagnóstico: <span>{{ $control->diagnosis }}</span></div>@endif
            <div class="line">Tratamiento: <span>{{ $control->treatment }}</span></div>
            @if($control->notes)<div class="line">Observaciones: <span>{{ $control->notes }}</span></div>@endif
        @empty
        @endforelse

        <div class="section" style="margin-top:34px">Datos del dueño</div>
        <div class="line">Nombre y apellido: <span>{{ $ownerName }}</span></div>
        <div class="line">Cédula: <span>{{ $owner->cedula }}</span></div>
        <div class="line">Teléfono: <span>{{ $owner->telefono ?: 'No registrado' }}</span></div>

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
            <p>Documento adjuntado para el registro {{ $animal->numero_planilla }}.</p>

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
