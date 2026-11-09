@extends('admin.layout')
@section('admin-content')
<div class="admin-head"><div><h1>Solicitudes</h1><div class="admin-muted">Vista global de las solicitudes ciudadanas.</div></div></div>
<form class="admin-form" method="GET"><input name="q" value="{{ request('q') }}" placeholder="Número o tipo"><select name="estado"><option value="">Todos los estados</option>@foreach(['pendiente','aprobada','rechazada'] as $s)<option @selected(request('estado')===$s) value="{{ $s }}">{{ ucfirst(str_replace('_',' ',$s)) }}</option>@endforeach</select><button class="admin-btn" type="submit">Filtrar</button><a class="admin-btn alt" href="{{ route('admin.solicitudes') }}">Limpiar</a></form>
<section class="admin-panel"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Número</th><th>Tipo</th><th>Ciudadano</th><th>Estado</th><th>Fecha</th></tr></thead><tbody>
@forelse($items as $x)<tr><td>{{ $x->numero_solicitud }}</td><td>{{ $x->requestType?->nombre ?? $x->tipo }}</td><td>{{ $x->user?->nombre }} {{ $x->user?->apellido }}<div class="admin-muted">{{ $x->user?->email }}</div></td><td><span class="admin-badge {{ $x->estado==='aprobada'?'good':($x->estado==='rechazada'?'bad':'warn') }}">{{ $x->requestStatus?->nombre ?? ucfirst($x->estado ?? 'sin estado') }}</span></td><td>{{ $x->created_at?->format('d/m/Y H:i') }}</td></tr>
@empty<tr><td colspan="5">No hay solicitudes para estos filtros.</td></tr>@endforelse
</tbody></table></div>{{ $items->links() }}</section>
@endsection
