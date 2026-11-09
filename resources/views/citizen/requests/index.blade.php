@extends('citizen.layout')

@section('title', 'Mis solicitudes')

@section('portal-content')
<div class="page-heading">
    <div>
        <span class="eyebrow">TRÁMITES Y AUTORIZACIONES</span>
        <h1>Mis solicitudes</h1>
        <p>Consulta el estado de tus trámites y revisa las observaciones de la Dirección.</p>
    </div>
    <a class="btn-primary" href="{{ route('ciudadano.solicitudes.create') }}">＋ Nueva solicitud</a>
</div>

<section class="panel-card">
    @if($requests->count() > 0)
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Tipo de solicitud</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($requests as $item)
                        @php
                            $typeCode = $item->requestType?->codigo ?? $item->tipo;
                            $statusCode = $item->requestStatus?->codigo ?? $item->estado;
                        @endphp
                        <tr>
                            <td><span class="record-number">{{ $item->numero_solicitud }}</span></td>
                            <td>{{ $item->requestType?->nombre ?? ([
                                'aval_esterilizacion' => 'Aval Jornada de Esterilización',
                                'exhibiciones_eventos' => 'Avales o permisos para exhibiciones y eventos',
                                'establecimiento_comercial' => 'Permiso para establecimiento comercial de fauna',
                                'animales_peligrosos' => 'Certificado de tenencia de animales potencialmente peligrosos',
                            ][$typeCode] ?? $typeCode ?? 'Sin tipo') }}</td>
                            <td>
                                {{ $item->created_at->format('d/m/Y') }}

                                @if(data_get($item->datos, 'fecha_cita') && data_get($item->datos, 'hora_cita'))
                                    <div style="margin-top:6px;color:#087f5b;font-size:.88rem">
                                        <strong>Citado:</strong>
                                        {{ \Illuminate\Support\Carbon::parse(data_get($item->datos, 'fecha_cita'))->format('d/m/Y') }}
                                        · {{ data_get($item->datos, 'hora_cita') }}
                                    </div>
                                @endif

                                @if($typeCode === 'establecimiento_comercial' && data_get($item->datos, 'fecha_inspeccion') && data_get($item->datos, 'hora_inspeccion'))
                                    <div style="margin-top:6px;color:#8a5a00;font-size:.88rem">
                                        <strong>Inspección:</strong>
                                        {{ \Illuminate\Support\Carbon::parse(data_get($item->datos, 'fecha_inspeccion'))->format('d/m/Y') }}
                                        · {{ data_get($item->datos, 'hora_inspeccion') }}
                                        @if(data_get($item->datos, 'inspeccion_realizada'))
                                            <div>Inspección realizada; cita pendiente.</div>
                                        @else
                                            <div>Inspección pendiente.</div>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="status-marker {{ $statusCode === 'rechazada' ? 'rejected' : '' }}"></span>
                                <span class="status-pill status-{{ $statusCode }}">{{ $item->requestStatus?->nombre ?? ucfirst(str_replace('_', ' ', $statusCode ?? 'sin estado')) }}</span>
                            </td>
                            <td>
                                <div class="action-links">
                                    <a class="icon-action" target="_blank" rel="noopener noreferrer"
                                       title="Ver planilla" aria-label="Ver planilla"
                                       href="{{ route('ciudadano.solicitudes.planilla', $item) }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                            <path d="M14 2v6h6M8 13h8M8 17h8"/>
                                        </svg>
                                    </a>

                                    @if($statusCode === 'aprobada')
                                    @endif

                                    @if($statusCode === 'rechazada')
                                        <button class="text-button" type="button"
                                                onclick="showReject({{ \Illuminate\Support\Js::from($item->motivo_rechazo ?: 'La Dirección no ha agregado detalles adicionales.') }})"
                                                title="Motivo del rechazo" aria-label="Motivo del rechazo">ⓘ</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $requests->links() }}
    @else
        <div class="empty-state">
            <span>▤</span>
            <strong>No has enviado solicitudes</strong>
            <p>Selecciona el trámite que necesitas iniciar.</p>
            <a class="btn-primary" href="{{ route('ciudadano.solicitudes.create') }}">Crear solicitud</a>
        </div>
    @endif
</section>

<div class="modal-layer" id="rejectModal">
    <div class="modal-card">
        <button type="button" class="modal-close" onclick="hideReject()">×</button>
        <span class="eyebrow">DETALLE DEL TRÁMITE</span>
        <h2>Motivo del rechazo</h2>
        <p id="rejectText"></p>
        <button class="btn-primary" type="button" onclick="hideReject()">Entendido</button>
    </div>
</div>

<script>
    function showReject(text) {
        document.getElementById('rejectText').textContent = text;
        document.getElementById('rejectModal').classList.add('open');
    }

    function hideReject() {
        document.getElementById('rejectModal').classList.remove('open');
    }
</script>
@endsection
