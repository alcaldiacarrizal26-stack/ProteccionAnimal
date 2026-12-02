@extends('director.layout')

@section('title', $title)

@section('content')
@if($page === 'soporte')<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">.support-unified .d-panel{border-radius:18px;box-shadow:0 5px 24px #20324b0a;padding:22px}.support-unified .d-form input,.support-unified .d-form select,.support-unified .d-form textarea{border-radius:10px;padding:12px;border:1px solid #dfe3ed;width:100%}.support-unified .d-form label{display:flex;flex-direction:column;gap:7px}.support-unified .d-form{gap:16px}</style><div class="support-unified">@endif
<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">.record-number-link{font-weight:800;color:#087d70;text-decoration:none}.record-number-link:hover{text-decoration:underline}</style>
<div class="d-head">
    <div>
        <h1>{{ $title }}</h1>
        <div class="muted">Consulta y administra los registros del sistema.</div>
    </div>
    @if ($page === 'campanas')
        <a class="d-btn" href="{{ route('director.campanas.create') }}">＋ Nueva campaña</a>
    @elseif ($page === 'censo')
        <div class="censo-action-wrap"><label class="sr-only" for="censo-accion">Acciones del censo</label><select id="censo-accion" class="censo-action-select" data-navigate-select><option value="">Acciones del censo</option><option value="{{ route('director.censo.create') }}">Registrar animal</option><option value="{{ route('director.censo.control.rabia') }}">Control integral de la rabia</option><option value="{{ route('director.censo.control.esterilizaciones') }}">Control de esterilizaciones</option><option value="{{ route('director.censo.control.veterinaria') }}">Control de atención veterinaria</option></select></div>
    @endif
</div>

@if (in_array($page, ['solicitudes', 'reportes', 'censo']))
    <form class="d-filters" method="GET">
        @if ($page !== 'censo')
            <select name="estado">
                <option value="">Todos los estados</option>
                @foreach ($page === 'solicitudes' ? ['pendiente', 'aprobada', 'rechazada'] : ['pendiente', 'resuelto', 'rechazada'] as $status)
                    <option value="{{ $status }}" @selected(request('estado') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <select name="tipo">
                <option value="">Todos los tipos</option>
                @if ($page === 'solicitudes')
                    @foreach (\App\Models\RequestType::query()->whereIn('id', \App\Models\CitizenRequest::query()->select('request_type_id')->distinct())->orderBy('nombre')->get(['id','nombre']) as $type)
                        <option value="{{ $type->id }}" @selected((string) request('tipo') === (string) $type->id)>{{ $type->nombre }}</option>
                    @endforeach
                @else
                    @foreach (\App\Models\CaseReport::query()->select('tipo')->distinct()->orderBy('tipo')->pluck('tipo') as $type)
                        <option value="{{ $type }}" @selected(request('tipo') === $type)>{{ $type }}</option>
                    @endforeach
                @endif
            </select>
        @else
            <select name="sexo">
                <option value="">Todos los sexos</option>
                <option>Macho</option>
                <option>Hembra</option>
                <option>No determinado</option>
            </select>
            <select name="esterilizado">
                <option value="">Esterilización: todos</option>
                <option value="1">Esterilizado</option>
                <option value="0">No esterilizado</option>
            </select>
            <select name="patologias">
                <option value="">Todas las patologías</option>
                <option value="1">Con patologías</option>
            </select>
        @endif
        <button class="d-btn" type="submit">Filtrar</button>
        <a class="d-btn secondary" href="{{ url()->current() }}">Limpiar</a>
    </form>
@endif

@if ($page === 'soporte')
    @if (session('status'))
        <div class="flash-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash-error">{{ $errors->first() }}</div>
    @endif
    <section class="d-panel">
        <h2>Crear ticket de soporte</h2>
        <form class="d-form" method="POST" action="{{ route('director.soporte.store') }}">
            @csrf
            <label>Asunto *
                <input name="asunto" required maxlength="180" value="{{ old('asunto') }}" placeholder="Resumen breve del problema">
            </label>
            <label>Tipo de falla *
                <select name="tipo_falla" required>
                    <option value="">Selecciona una opción</option>
                    @foreach (['Acceso al sistema', 'Error al cargar información', 'Problema con un formulario', 'Problema de rendimiento', 'Error en reportes', 'Otro problema'] as $type)
                        <option value="{{ $type }}" @selected(old('tipo_falla') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label class="full">Descripción del problema *
                <textarea name="descripcion" rows="5" required maxlength="4000" placeholder="¿Qué estabas haciendo? ¿Qué mensaje apareció?">{{ old('descripcion') }}</textarea>
            </label>
            <div class="full"><button class="d-btn" type="submit">Enviar a soporte</button></div>
        </form>
    </section>
@endif

<section class="d-panel">
    <div class="d-table-wrap">
        <table>
            <thead>
            <tr>
                @if ($page === 'solicitudes')
                    <th>N.º solicitud</th><th>Tipo</th><th>Ciudadano</th><th>Fecha</th><th>Estado</th>
                @elseif ($page === 'reportes')
                    <th>N.º reporte</th><th>Tipo</th><th>Ubicación</th><th>Ciudadano</th><th>Estado</th>
                @elseif ($page === 'censo')
                    <th>Registro</th><th>Especie</th><th>Sexo</th><th>Esterilizado</th><th>Patologías</th><th>Cuidador/Teléfono</th><th>Acciones</th>
                @elseif ($page === 'campanas')
                    <th>Flyer</th><th>Tipo de campaña</th><th>Fecha</th><th>Lugar</th><th>Estado</th><th>Acciones</th>
                @elseif ($page === 'soporte')
                    <th>Ticket</th><th>Asunto</th><th>Ciudadano</th><th>Fecha</th><th>Estado</th>
                @elseif ($page === 'notificaciones')
                    <th>Notificación</th><th>Tipo</th><th>Fecha</th><th>Leída</th>
                @endif
            </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    @if ($page === 'solicitudes')
                        <td><a class="record-number-link" href="{{ route('director.solicitudes.detalle',$item) }}">{{ $item->numero_solicitud }}</a></td>
                        <td>{{ $item->requestType?->nombre ?? 'Tipo no disponible' }}</td>
                        <td>{{ $item->user?->nombre }} {{ $item->user?->apellido }}</td>
                        <td>{{ ($item->fecha_solicitud ?? $item->created_at) ? \Illuminate\Support\Carbon::parse($item->fecha_solicitud ?? $item->created_at)->format('d/m/Y') : '—' }}</td>
                        <td>@php($statusCode = $item->requestStatus?->codigo ?? 'pendiente')<span class="d-pill {{ $statusCode }}">{{ $item->requestStatus?->nombre ?? ucfirst($statusCode) }}</span></td>
                    @elseif ($page === 'reportes')
                        <td><a class="d-table-link" href="{{ route('director.reportes.detalle', $item) }}">{{ $item->numero_reporte }}</a></td>
                        <td>{{ $item->tipo }}</td>
                        <td>{{ $item->ubicacion }}</td>
                        <td>{{ $item->user?->nombre }} {{ $item->user?->apellido }}</td>
                        <td><span class="d-pill {{ $item->estado }}">{{ ucfirst($item->estado) }}</span></td>
                    @elseif ($page === 'censo')
                        <td><a class="d-table-link" href="{{ route('director.censo.detalle', $item) }}">{{ $item->numero_planilla ?: ('REG-'.$item->id) }}</a></td>
                        <td>{{ $item->especie }}</td>
                        <td>{{ $item->sexo }}</td>
                        <td><span class="d-pill {{ $item->esterilizado ? 'resuelto' : 'pendiente' }}">{{ $item->esterilizado ? 'Sí' : 'No' }}</span></td>
                        <td>{{ $item->patologias ?: 'Ninguna indicada' }}</td>
                        <td>
                            {{ trim(($item->cuidador_nombre ?: $item->user?->nombre ?: 'Comunitario').' '.($item->cuidador_apellido ?: $item->user?->apellido)) }}
                            <div class="muted">{{ $item->cuidador_telefono ?: ($item->user?->telefono ?: 'Teléfono no registrado') }}</div>
                        </td>
                        <td>
                            <div class="action-links">
                                <a class="icon-action" href="{{ route('director.censo.planilla', $item) }}" target="_blank" rel="noopener" title="Descargar planilla" aria-label="Descargar planilla de {{ $item->nombre }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v4h16v-4"/></svg>
                                </a>
                            </div>
                        </td>
                    @elseif ($page === 'campanas')
                        <td>
                            @if ($item->imagen_path)
                                <img class="campaign-list-image" src="{{ asset('storage/'.$item->imagen_path) }}" alt="Flyer">
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $item->tipo }}</td>
                        <td>{{ $item->fecha_inicio ? \Illuminate\Support\Carbon::parse($item->fecha_inicio)->format('d/m/Y') : '—' }} @if ($item->hora) · {{ $item->hora }} @endif</td>
                        <td>{{ $item->ubicacion }}</td>
                        <td><span class="d-pill {{ $item->estado }}">{{ ucfirst($item->estado) }}</span></td>
                        <td>
                            @if(($item->fecha_fin && ($item->fecha_fin->isToday() || $item->fecha_fin->isFuture())) || (!$item->fecha_fin && (!$item->fecha_inicio || $item->fecha_inicio->isToday() || $item->fecha_inicio->isFuture())))
                            <div class="action-links campaign-actions">
                                <a class="icon-action" href="{{ route('director.campanas.edit', $item) }}" title="Editar campaña" aria-label="Editar campaña {{ $item->titulo }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg></a>
                                @if ($item->estado === 'publicada')
                                <form method="POST" action="{{ route('director.campanas.estado', $item) }}">@csrf @method('PATCH')
                                    <button class="icon-action" type="submit" name="estado" value="cerrada" title="Cerrar campaña" aria-label="Cerrar campaña"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></button>
                                    <button class="icon-action icon-action-danger" type="submit" name="estado" value="cancelada" title="Cancelar campaña" aria-label="Cancelar campaña"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
                                </form>
                                @endif
                            </div>
                            @else <span class="muted">Campaña finalizada ·</span> @endif
                        </td>
                    @elseif ($page === 'soporte')
                        <td>{{ $item->numero_ticket }}</td>
                        <td>{{ $item->asunto }}<div class="muted">{{ $item->tipo_falla }}</div><div class="muted">{{ \Illuminate\Support\Str::limit($item->descripcion, 120) }}</div></td>
                        <td>{{ $item->user?->nombre }} {{ $item->user?->apellido }}</td>
                        <td>{{ $item->created_at ? \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y') : '—' }}</td>
                        <td><span class="d-pill {{ $item->estado }}">{{ ucfirst($item->estado) }}</span></td>
                    @elseif ($page === 'notificaciones')
                        <td><b>{{ $item->titulo }}</b><div class="muted">{{ $item->mensaje }}</div></td>
                        <td>{{ $item->tipo }}</td>
                        <td>{{ $item->created_at ? \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') : '—' }}</td>
                        <td>{{ $item->leida_at ? 'Sí' : 'No' }}</td>
                    @endif
                </tr>
            @empty
                <tr><td class="empty-list-cell" colspan="8">No hay registros para mostrar.</td></tr>
            @endforelse
            </tbody>
        </table>
<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
.censo-action-wrap{display:flex;justify-content:flex-end}.censo-action-select{width:auto;max-width:245px;min-width:205px;padding:8px 30px 8px 11px;border:1px solid #b9d9c8;border-radius:9px;background:#f3fbf6;color:#285d43;font-size:13px;font-weight:600;box-shadow:none}.censo-action-select:focus{outline:2px solid #b5dfc7;outline-offset:1px}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
</style>
    </div>
    <div class="list-pagination">{{ $items->links() }}</div>
</section>

@if ($page === 'notificaciones')
    <form method="POST" action="{{ route('director.notificaciones.leer') }}">
        @csrf
        <button class="d-btn" type="submit">Marcar todas como leídas</button>
    </form>
@endif
@if($page === 'soporte')</div>@endif
@endsection
