<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Planilla {{ $animal->numero_planilla }}</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        body{margin:0;background:#eee;color:#111;font:14px/1.35 Arial,Helvetica,sans-serif}
        .toolbar{position:sticky;top:0;display:flex;justify-content:center;gap:10px;padding:14px;background:#fff}
        .toolbar button,.toolbar a{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:6px;background:#16854a;color:#fff;padding:10px 14px;font:700 12px Arial,sans-serif;text-decoration:none;cursor:pointer}
        .sheet{box-sizing:border-box;width:210mm;min-height:297mm;margin:18px auto;padding:14mm 15mm;background:#fff}
        .head{display:flex;align-items:center;gap:14px;border-bottom:4px solid #1faa59;padding-bottom:14px}
        .head img{width:62px;height:62px;object-fit:contain}
        .org{font-size:12px;line-height:1.7}
        .number{margin-left:auto;font-weight:700;white-space:nowrap}
        h1{text-align:center;font-size:20px;margin:25px 0}
        .section{margin-top:18px;padding:8px 0;border-bottom:1px solid #9bd4ae;color:#145d34;font-weight:700;text-transform:uppercase}
        .rows{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:14px 4px}
        .field span{display:block;color:#62716b;font-size:11px}
        .field strong{display:block;min-height:18px;border-bottom:1px solid #d8e0dc;padding:5px 0;font-weight:500;overflow-wrap:anywhere}
        .full{grid-column:1/-1}
        .foot{margin-top:30px;color:#68766f;font-size:10px}
        @media(max-width:700px){.sheet{width:100%;min-height:0;margin:0;padding:24px}.head img{width:48px;height:48px}.number{font-size:11px}}
        @media print{@page{size:A4 portrait;margin:16mm}body{background:#fff}.toolbar{display:none}.sheet{width:auto;min-height:auto;margin:0;padding:0;page-break-after:always;break-after:page}.sheet:last-child{page-break-after:auto;break-after:auto}}
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="Acciones de planilla">
        <button type="button" data-print aria-label="Imprimir o guardar planilla como PDF">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v4h16v-4"/></svg>
            Descargar / imprimir planilla
        </button>
        <a href="{{ route('director.censo') }}">Volver al censo</a>
    </nav>
    <article class="sheet">
        <header class="head">
            <img src="{{ asset('images/carrizal.png') }}" alt="Alcaldía del Municipio Carrizal">
            <div class="org"><strong>Alcaldía del Municipio Carrizal</strong><br>Dirección de Protección Animal<br>Registro de animal comunitario</div>
            <img src="{{ asset('images/p_animal.png') }}" alt="Dirección de Protección Animal">
            <div class="number">N.º {{ $animal->numero_planilla }}</div>
        </header>
        <h1>Planilla de registro de animal</h1>

        @if(isset($animal->rabiesVaccinations) && $animal->rabiesVaccinations->isNotEmpty())
        <div class="section">CONTROL INTEGRAL DE LA RABIA</div>
        <div class="rows">
            @foreach($animal->rabiesVaccinations->sortByDesc('vaccinated_at') as $vaccination)
                <div class="field"><span>Fecha de vacunación</span><strong>{{ optional($vaccination->vaccinated_at)->format('d/m/Y') }}</strong></div>
                <div class="field"><span>Vacuna</span><strong>{{ $vaccination->vaccine_name }}</strong></div>
                <div class="field full"><span>Entidad de salud / jornada</span><strong>{{ $vaccination->health_entity }}</strong></div>
            @endforeach
        </div>
        @endif

        <div class="section">DATOS DEL ANIMAL</div>
        <div class="rows">
            <div class="field"><span>Nombre</span><strong>{{ $animal->nombre ?: 'No indicado' }}</strong></div>
            <div class="field"><span>Especie</span><strong>{{ $animal->especie }}</strong></div>
            <div class="field"><span>Raza</span><strong>{{ $animal->raza ?: 'No indicada' }}</strong></div>
            <div class="field"><span>Edad</span><strong>{{ $animal->edad_valor }} {{ $animal->edad_unidad }}</strong></div>
            <div class="field"><span>Sexo</span><strong>{{ $animal->sexo }}</strong></div>
            <div class="field"><span>Peso</span><strong>{{ number_format((float) $animal->peso_valor, 2) }} {{ $animal->peso_unidad }}</strong></div>
            <div class="field"><span>Color</span><strong>{{ $animal->color ?: 'No indicado' }}</strong></div>
            <div class="field"><span>Esterilizado</span><strong>{{ $animal->esterilizado ? 'Sí' : 'No' }}</strong></div>
            <div class="field full"><span>Patologías / observaciones</span><strong>{{ $animal->patologias ?: 'Ninguna indicada' }}</strong></div>
            <div class="field full"><span>Dirección / sector</span><strong>{{ $animal->direccion }}</strong></div>
        </div>

        <div class="section">Control veterinario por parte de la Alcaldía</div>
        <div class="rows">
            <div class="field"><span>Esterilización realizada por la Alcaldía</span><strong>{{ $animal->sterilizations->isNotEmpty() ? 'Sí' : 'No hay registro' }}</strong></div>
            <div class="field"><span>Vacunación antirrábica por la Alcaldía</span><strong>{{ $animal->rabiesVaccinations->isNotEmpty() ? 'Sí' : 'No hay registro' }}</strong></div>
            @foreach($animal->sterilizations as $control)
                <div class="field"><span>Esterilización · Fecha</span><strong>{{ $control->sterilized_at?->format('d/m/Y') }} · {{ $control->notes ?: 'Sin observaciones' }}</strong></div>
            @endforeach
            @foreach($animal->rabiesVaccinations->sortByDesc('vaccinated_at') as $control)
                <div class="field"><span>Vacunación · {{ $control->vaccine_name }}</span><strong>{{ $control->vaccinated_at?->format('d/m/Y') }} · {{ $control->health_entity }}</strong></div>
            @endforeach
            <div class="field full"><span>Atención médica veterinaria por la Alcaldía</span><strong>{{ $animal->veterinaryAttentions->isNotEmpty() ? 'Sí' : 'No hay registro' }}</strong></div>
            @foreach($animal->veterinaryAttentions as $control)
                <div class="field"><span>Atención · Fecha / veterinario</span><strong>{{ $control->attended_at?->format('d/m/Y') }} · {{ $control->veterinarian }}</strong></div>
                <div class="field"><span>Motivo</span><strong>{{ $control->reason }}</strong></div>
                @if($control->diagnosis)<div class="field"><span>Diagnóstico</span><strong>{{ $control->diagnosis }}</strong></div>@endif
                <div class="field full"><span>Tratamiento / observaciones</span><strong>{{ $control->treatment }}{{ $control->notes ? ' · '.$control->notes : '' }}</strong></div>
            @endforeach
        </div>

        <div class="section">DATOS DEL CUIDADOR</div>
        <div class="rows">
            <div class="field"><span>Nombre y apellido</span><strong>{{ trim(($animal->cuidador_nombre ?: $animal->user?->nombre ?: '').' '.($animal->cuidador_apellido ?: $animal->user?->apellido ?: '')) ?: 'No registrado' }}</strong></div>
            <div class="field"><span>Cédula</span><strong>{{ $animal->cuidador_cedula ?: ($animal->user?->cedula ?: 'No registrada') }}</strong></div>
            <div class="field"><span>Teléfono</span><strong>{{ $animal->cuidador_telefono ?: ($animal->user?->telefono ?: 'No registrado') }}</strong></div>
            <div class="field"><span>Fecha de registro</span><strong>{{ $animal->created_at?->format('d/m/Y') ?: 'No indicada' }}</strong></div>
        </div>

        <p class="foot">Documento generado por el sistema el {{ now()->format('d/m/Y H:i') }}. Verifique los datos antes de su uso oficial.</p>
    </article>
</body>
</html>