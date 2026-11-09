@extends('admin.layout')

@section('admin-content')
<div class="admin-head">
    <div>
        <h1>Actividad y auditoría</h1>
        <div class="admin-muted">Movimientos recientes y registro de acciones administrativas.</div>
    </div>
</div>

<div class="admin-grid2">
    @foreach ([['Usuarios recientes', $recentUsers, 'email', 'role'], ['Solicitudes recientes', $recentRequests, 'numero_solicitud', 'estado'], ['Reportes recientes', $recentReports, 'numero_reporte', 'estado'], ['Tickets recientes', $recentTickets, 'numero_ticket', 'estado']] as [$title, $rows, $field, $status])
        <section class="admin-panel">
            <h2>{{ $title }}</h2>
            @forelse ($rows as $row)
                <div class="admin-activity-row">
                    <strong>{{ $row->$field }}</strong>
                    <span class="admin-badge">{{ $row->$status }}</span>
                    <div class="admin-muted">{{ $row->created_at?->format('d/m/Y H:i') }}</div>
                </div>
            @empty
                <p class="admin-muted">Sin actividad reciente.</p>
            @endforelse
        </section>
    @endforeach
</div>

<section class="admin-panel admin-audit-panel">
    <div class="admin-head">
        <div><h2>Registro de auditoría</h2><div class="admin-muted">Cambios y acciones realizados desde administración.</div></div>
    </div>
    <form class="admin-form" method="GET">
        <input name="q" value="{{ request('q') }}" placeholder="Buscar acción o detalle">
        <button class="admin-btn" type="submit">Buscar</button>
        <a class="admin-btn alt" href="{{ route('admin.auditoria') }}">Limpiar</a>
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>{{ $item->created_at }}</td>
                    <td>{{ $item->nombre }} {{ $item->apellido }}<div class="admin-muted">ID: {{ $item->user_id ?? 'sistema' }}</div></td>
                    <td>{{ $item->action }}</td>
                    <td>{{ $item->detail }}</td>
                    <td>{{ $item->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Aún no hay eventos de auditoría.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="admin-pagination">{{ $items->links() }}</div>
</section>
@endsection
