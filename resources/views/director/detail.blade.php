@extends('director.layout')

@section('title', ucfirst($kind).' · '.$item->id)

@section('content')
<div class="d-head">
    <div>
        <h1>Detalle de {{ $kind }}</h1>
        <div class="muted">Registro #{{ $item->numero_solicitud ?? $item->numero_reporte }} · Creado el {{ $item->created_at->format('d/m/Y H:i') }}</div>
    </div>
    <a class="d-btn secondary" href="{{ route($kind === 'solicitud' ? 'director.solicitudes' : 'director.reportes') }}">← Volver al listado</a>
</div>

<div class="d-detail">
    <section class="d-panel">
        <h2>Información general</h2>
        @if ($kind === 'solicitud')
            <div class="d-kv"><span>Tipo de solicitud</span><b>{{ $item->requestType?->nombre ?? 'Tipo no disponible' }}</b></div>
            <div class="d-kv"><span>Número</span><b>{{ $item->numero_solicitud }}</b></div>
            <div class="d-kv"><span>Estado</span><b><span class="d-pill {{ $item->requestStatus?->codigo ?? 'pendiente' }}">{{ $item->requestStatus?->nombre ?? 'Pendiente' }}</span></b></div>
            @if ($item->animal)
                <div class="d-kv"><span>Animal asociado</span><b>{{ $item->animal->nombre }} · {{ $item->animal->especie }}</b></div>
            @endif
            @foreach (($item->datos ?? []) as $key => $value)
                <div class="d-kv">
                    <span>{{ ucfirst(str_replace('_', ' ', $key)) }}</span>
                    <b>{{ is_array($value) ? implode(', ', $value) : $value }}</b>
                </div>
            @endforeach
            @if ($item->documentos)
                <div class="d-kv"><span>Documentos adjuntos</span><b>{{ count($item->documentos) }} archivo(s) recibido(s)<div class="request-document-links">@foreach ($item->documentos as $key => $path)<a class="d-btn secondary" target="_blank" rel="noopener noreferrer" href="{{ route('director.solicitudes.archivo', [$item, $key]) }}">Ver {{ ucfirst(str_replace('_',' ',$key)) }} ↗</a>@endforeach</div></b></div>
            @endif
        @else
            <div class="d-kv"><span>Tipo de reporte</span><b>{{ $item->tipo }}</b></div>
            <div class="d-kv"><span>Número</span><b>{{ $item->numero_reporte }}</b></div>
            <div class="d-kv"><span>Ubicación</span><b>{{ $item->ubicacion }}</b></div>
            <div class="d-kv"><span>Descripción</span><b>{{ $item->descripcion }}</b></div>
            @if($item->evidencias)<div class="d-kv evidence-kv"><span>Evidencia fotográfica ({{ count($item->evidencias) }})</span><div class="report-evidence-grid">@foreach($item->evidencias as $index => $photo)<a href="{{ route('director.reportes.evidencia', [$item, $index]) }}" target="_blank" rel="noopener noreferrer"><img class="report-evidence-image" src="{{ route('director.reportes.evidencia', [$item, $index]) }}" alt="Evidencia del reporte" loading="lazy"></a>@endforeach</div></div>@endif
            <div class="d-kv"><span>Estado actual</span><b><span class="d-pill {{ $item->estado }}">{{ ucfirst($item->estado) }}</span></b></div>
        @endif

        <h2 class="citizen-data-heading">Datos del ciudadano</h2>
        <div class="d-kv"><span>Nombre</span><b>{{ $item->user?->nombre }} {{ $item->user?->apellido }}</b></div>
        <div class="d-kv"><span>Teléfono</span><b>{{ $item->user?->telefono ?: 'No registrado' }}</b></div>
        <div class="d-kv"><span>Cédula</span><b>{{ $item->user?->cedula ?: 'No registrada' }}</b></div>
    </section>

    <aside class="d-panel">
        <h2>Revisión y decisión</h2>
        @if (session('status'))<p class="muted" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if ($kind === 'solicitud')
            <p class="muted">Revisa la solicitud y registra la decisión oficial.</p>
            <form method="POST" action="{{ route('director.solicitudes.actualizar', $item) }}">
                @csrf @method('PATCH')
                <label for="estado">Estado de la solicitud</label>
                <select id="estado" class="d-decision-select" name="estado" required>
                    <option value="pendiente" @selected(old('estado', $item->estado) === 'pendiente')>Pendiente</option>
                    <option value="aprobada" @selected(old('estado', $item->estado) === 'aprobada')>Aprobada</option>
                    <option value="rechazada" @selected(old('estado', $item->estado) === 'rechazada')>Rechazada</option>
                </select>
                <div id="motivo-wrap" class="rejection-reason-wrap" hidden><label for="motivo-rechazo">Motivo del rechazo *</label><textarea id="motivo-rechazo" name="motivo_rechazo" rows="4" maxlength="2000" class="full-width">{{ old('motivo_rechazo', $item->motivo_rechazo) }}</textarea></div>
                <button class="d-btn decision-submit" type="submit">Guardar decisión</button>
            </form>
            @if ($item->estado === 'aprobada')
                <hr class="detail-divider">
                <h3>Agenda de inspección y cita</h3>
                @if ($item->tipo === 'establecimiento_comercial')
                    <p class="muted">Primero agenda la inspección del local. Después de realizarla, márcala como realizada para habilitar la cita del ciudadano.</p>
                    <form method="POST" action="{{ route('director.solicitudes.agenda',$item) }}" class="inspection-schedule-form">
                        @csrf<input type="hidden" name="action" value="inspeccion">
                        <label for="fecha_inspeccion">Fecha de inspección del local</label><input id="fecha_inspeccion" type="date" name="fecha_inspeccion" min="{{ now()->format('Y-m-d') }}" value="{{ data_get($item->datos,'fecha_inspeccion') }}" required>
                        <label for="hora_inspeccion">Hora de inspección</label><input id="hora_inspeccion" type="time" name="hora_inspeccion" value="{{ data_get($item->datos,'hora_inspeccion') }}" required>
                        <button class="d-btn" type="submit">Guardar inspección</button>
                    </form>
                    @if(data_get($item->datos,'fecha_inspeccion') && data_get($item->datos,'hora_inspeccion'))
                        <p><strong>Inspección:</strong> {{ \Illuminate\Support\Carbon::parse(data_get($item->datos,'fecha_inspeccion'))->format('d/m/Y') }} · {{ data_get($item->datos,'hora_inspeccion') }} — <strong>{{ data_get($item->datos,'inspeccion_realizada') ? 'Realizada' : 'Pendiente' }}</strong></p>
                        @unless(data_get($item->datos,'inspeccion_realizada'))<form method="POST" action="{{ route('director.solicitudes.agenda',$item) }}">@csrf<input type="hidden" name="action" value="inspeccion_realizada"><button class="d-btn secondary" type="submit">Marcar inspección como realizada</button></form>@endunless
                    @endif
                @endif
                @if ($item->tipo !== 'establecimiento_comercial' || data_get($item->datos,'inspeccion_realizada') === true)
                    <form method="POST" action="{{ route('director.solicitudes.agenda',$item) }}" class="appointment-schedule-form">
                        @csrf<input type="hidden" name="action" value="cita"><h4>Programar cita del ciudadano</h4>
                        <label for="fecha_cita">Fecha de la cita</label><input id="fecha_cita" type="date" name="fecha_cita" min="{{ now()->format('Y-m-d') }}" value="{{ data_get($item->datos,'fecha_cita') }}" required>
                        <label for="hora_cita">Hora de la cita</label><input id="hora_cita" type="time" name="hora_cita" value="{{ data_get($item->datos,'hora_cita') }}" required>
                        <button class="d-btn" type="submit">Guardar cita</button>
                    </form>
                @else<p class="muted">La cita se habilitará después de marcar la inspección como realizada.</p>@endif
                @if(data_get($item->datos,'fecha_cita') && data_get($item->datos,'hora_cita'))<p><strong>Cita agendada:</strong> {{ \Illuminate\Support\Carbon::parse(data_get($item->datos,'fecha_cita'))->format('d/m/Y') }} · {{ data_get($item->datos,'hora_cita') }}</p>@endif
                <hr class="detail-divider">
                @if ($item->tipo === 'inspeccion_local')
                    @if ($item->fecha_inspeccion && $item->hora_inspeccion)<a class="d-btn secondary" target="_blank" rel="noopener noreferrer" href="{{ route('director.solicitudes.inspeccion-avala', $item) }}">Ver notificación de inspección ↗</a>@else<p class="muted">La notificación estará disponible cuando se registren la fecha y hora de inspección.</p>@endif
                
                @endif
            @endif
        @else
            <p class="muted">Actualiza el estado del reporte ciudadano.</p>
            <form method="POST" action="{{ route('director.reportes.actualizar', $item) }}">
                @csrf @method('PATCH')
                <label for="estado">Estado del reporte</label>
                <select id="estado" class="d-decision-select" name="estado" required>
                    <option value="pendiente" @selected(old('estado', $item->estado) === 'pendiente')>Pendiente</option>
                    <option value="resuelto" @selected(old('estado', $item->estado) === 'resuelto')>Resuelto</option>
                    <option value="rechazada" @selected(old('estado', $item->estado) === 'rechazada')>Rechazado</option>
                </select>
                <div id="motivo-wrap" class="rejection-reason-wrap" hidden><label for="motivo-rechazo">Motivo del rechazo *</label><textarea id="motivo-rechazo" name="motivo_rechazo" rows="4" maxlength="2000" class="full-width">{{ old('motivo_rechazo', $item->motivo_rechazo) }}</textarea></div>
                <button class="d-btn decision-submit" type="submit">Guardar decisión</button>
            </form>
            <hr class="detail-divider">
        @endif
    </aside>
</div>
@endsection
