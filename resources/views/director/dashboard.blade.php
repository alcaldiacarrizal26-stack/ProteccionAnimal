@extends('director.layout')

@section('title', 'Dashboard')

@section('content')
    <div class="d-head">
        <div>
            <h1>Resumen general</h1>
            <div class="muted">Indicadores de gestión y actividad reciente.</div>
        </div>
        <span class="d-pill">{{ now()->translatedFormat('d M Y') }}</span>
    </div>

    <div class="d-grid">
        @foreach ([
            ['Solicitudes recibidas', $counts['solicitudes'], 'director.solicitudes'],
            ['Pendientes de revisión', $counts['pendientes'], 'director.solicitudes?estado=pendiente'],
            ['Reportes ciudadanos', $counts['reportes'], 'director.reportes'],
            ['Animales censados', $counts['animales'], 'director.censo'],
        ] as $index => [$label, $number, $url])
            <a class="d-card d-stat d-stat-tone-{{ $index }}" href="{{ $url === 'director.solicitudes?estado=pendiente' ? route('director.solicitudes', ['estado' => 'pendiente']) : route($url) }}">
                <label><i class="dot"></i>{{ $label }}</label>
                <strong>{{ number_format($number) }}</strong>
                <div class="muted">Consultar registros →</div>
            </a>
        @endforeach
    </div>

    <div class="d-grid director-dashboard-grid">
        <section class="d-panel">
            <h2>Solicitudes recientes <a class="d-btn secondary dashboard-view-all" href="{{ route('director.solicitudes') }}">Ver todas</a></h2>
            <div class="d-table-wrap">
                <table>
                    <thead><tr><th>Número</th><th>Tipo</th><th>Ciudadano</th><th>Estado</th></tr></thead>
                    <tbody>
                        @forelse ($requests as $item)
                            <tr>
                                <td><a class="d-table-link" href="{{ route('director.solicitudes.detalle', $item) }}">{{ $item->numero_solicitud }}</a></td>
                                <td>{{ $item->requestType?->nombre ?? 'Tipo no disponible' }}</td>
                                <td>{{ $item->user?->nombre }} {{ $item->user?->apellido }}</td>
                                <td>
                                    @php($statusCode = $item->requestStatus?->codigo ?? 'pendiente')
                                    <span class="d-pill {{ $statusCode }}">{{ $item->requestStatus?->nombre ?? ucfirst($statusCode) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No hay solicitudes registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="d-panel">
            <h2>Accesos rápidos</h2>
            <div class="d-quick-links">
                @foreach ([
                    ['Crear campaña', 'director.campanas.create', 'Publica un flyer en la landing'],
                    ['Registrar animal comunitario', 'director.censo.create', 'Añade un registro al censo'],
                    ['Generar reporte', 'director.estadisticas', 'Resumen semanal, mensual o trimestral'],
                ] as [$label, $route, $description])
                    <a class="d-quick-link" href="{{ route($route) }}">
                        <b>{{ $label }} →</b>
                        <div class="muted">{{ $description }}</div>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    <section class="d-panel">
        <h2>Reportes ciudadanos recientes <a class="d-btn secondary dashboard-view-all" href="{{ route('director.reportes') }}">Ver todos</a></h2>
        <div class="d-table-wrap">
            <table>
                <thead><tr><th>Reporte</th><th>Tipo</th><th>Ubicación</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    @forelse ($reports as $item)
                        <tr>
                            <td>{{ $item->numero_reporte }}</td>
                            <td>{{ $item->tipo }}</td>
                            <td>{{ $item->ubicacion }}</td>
                            <td><span class="d-pill {{ $item->estado }}">{{ ucfirst($item->estado) }}</span></td>
                            <td><a class="d-table-link" href="{{ route('director.reportes.detalle', $item) }}">Revisar →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No hay reportes registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
