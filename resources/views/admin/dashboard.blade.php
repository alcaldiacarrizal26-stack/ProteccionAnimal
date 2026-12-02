@extends('admin.layout')

@section('admin-content')
    <div class="admin-head">
        <div>
            <h1>Dashboard administrativo</h1>
            <div class="admin-muted">Resumen del sistema y actividad reciente.</div>
        </div>
        <span class="admin-badge">{{ now()->format('d/m/Y H:i') }}</span>
    </div>

    <div class="admin-cards">
        @foreach ([
            ['Usuarios', $counts['users'], '#8054bb', 'admin.usuarios'],
            ['Solicitudes', $counts['requests'], '#e34c91', 'admin.solicitudes'],
            ['Reportes', $counts['reports'], '#f2ad36', 'admin.reportes'],
            ['Tickets', $counts['tickets'], '#43b7d8', 'admin.soporte'],
            ['Animales censados', $counts['animals'], '#38c976', 'admin.actividad'],
            ['Pendientes', $counts['pending'], '#ed884c', 'admin.solicitudes'],
        ] as $index => [$label, $value, $color, $route])
            <a class="admin-card admin-dashboard-card" href="{{ route($route) }}">
                <small><i class="accent admin-dashboard-accent admin-dashboard-accent-{{ $index }}"></i>{{ $label }}</small>
                <strong>{{ number_format($value) }}</strong>
                <div class="admin-muted">Ver detalles →</div>
            </a>
        @endforeach
    </div>

    <div class="admin-grid2">
        <section class="admin-panel">
            <div class="admin-head">
                <h2>Estado de la base de datos</h2>
                <a class="admin-btn alt" href="{{ route('admin.database') }}">Administrar</a>
            </div>
            <p><span class="admin-badge {{ $db['state'] === 'estable' ? 'good' : ($db['state'] === 'preventivo' ? 'warn' : 'bad') }}">{{ ucfirst($db['state']) }}</span></p>
            <p class="admin-muted">Conexión: {{ $db['connection'] }} · {{ $db['message'] }}</p>
            <a class="admin-btn" href="{{ route('admin.database') }}">Copias de seguridad →</a>
        </section>
        <section class="admin-panel">
            <h2>Accesos rápidos</h2>
            <p><a href="{{ route('admin.usuarios') }}">Gestionar usuarios y roles →</a></p>
            <p><a href="{{ route('admin.auditoria') }}">Consultar auditoría →</a></p>
        </section>
    </div>

    <section class="admin-panel admin-panel-spaced">
        <div class="admin-head">
            <h2>Solicitudes recientes</h2>
            <a class="admin-btn alt" href="{{ route('admin.solicitudes') }}">Ver todas</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Número</th><th>Tipo</th><th>Solicitante</th><th>Estado</th><th>Fecha</th></tr></thead>
                <tbody>
                    @forelse ($recentRequests as $request)
                        <tr>
                            <td>{{ $request->numero_solicitud }}</td>
                            <td>{{ $request->requestType?->nombre ?? $request->tipo }}</td>
                            <td>{{ $request->user?->nombre }} {{ $request->user?->apellido }}</td>
                            <td><span class="admin-badge {{ $request->estado === 'aprobada' ? 'good' : ($request->estado === 'rechazada' ? 'bad' : 'warn') }}">{{ $request->requestStatus?->nombre ?? ucfirst($request->estado ?? 'sin estado') }}</span></td>
                            <td>{{ $request->created_at?->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Sin solicitudes registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-panel admin-panel-spaced">
        <div class="admin-head">
            <h2>Reportes recientes</h2>
            <a class="admin-btn alt" href="{{ route('admin.reportes') }}">Ver todos</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Número</th><th>Tipo</th><th>Ubicación</th><th>Estado</th></tr></thead>
                <tbody>
                    @forelse ($recentReports as $report)
                        <tr>
                            <td>{{ $report->numero_reporte }}</td>
                            <td>{{ $report->requestType?->nombre ?? $report->tipo }}</td>
                            <td>{{ $report->ubicacion }}</td>
                            <td><span class="admin-badge {{ $report->estado === 'resuelto' ? 'good' : 'warn' }}">{{ ucfirst($report->estado) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Sin reportes registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
