@extends('admin.layout')

@section('admin-content')
    <div class="admin-head">
        <div>
            <h1>Soporte técnico</h1>
            <div class="admin-muted">Responde los tickets y actualiza su estado; se notificará al ciudadano.</div>
        </div>
    </div>

    <form class="admin-form">
        <input name="q" value="{{ request('q') }}" placeholder="Número de ticket o asunto">
        <select name="estado">
            <option value="">Todos los estados</option>
            @foreach (['pendiente', 'en_proceso', 'resuelto', 'cerrado'] as $status)
                <option @selected(request('estado') === $status) value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
            @endforeach
        </select>
        <button class="admin-btn">Filtrar</button>
    </form>

    @forelse ($items as $ticket)
        <section class="admin-panel support-ticket-panel">
            <div class="admin-head">
                <div>
                    <h2>{{ $ticket->asunto }}</h2>
                    <div class="admin-muted">{{ $ticket->numero_ticket }} · {{ $ticket->tipo_falla }} · {{ $ticket->user?->nombre }} {{ $ticket->user?->apellido }} ({{ $ticket->user?->email }})</div>
                </div>
                <span class="admin-badge {{ $ticket->estado === 'resuelto' ? 'good' : 'warn' }}">{{ ucfirst(str_replace('_', ' ', $ticket->estado)) }}</span>
            </div>
            <p>{{ $ticket->descripcion }}</p>
            @if ($ticket->respuesta)
                <div class="support-ticket-answer">
                    <strong>Respuesta actual</strong>
                    <p>{{ $ticket->respuesta }}</p>
                </div>
            @endif
            <form method="POST" action="{{ route('admin.soporte.reply', $ticket) }}">
                @csrf
                @method('PATCH')
                <label>Respuesta al ciudadano</label>
                <textarea class="support-ticket-response" name="respuesta" required maxlength="5000" rows="3" placeholder="Escribe la respuesta o instrucciones...">{{ old('respuesta', $ticket->respuesta) }}</textarea>
                <div class="admin-form">
                    <select name="estado">
                        @foreach (['pendiente', 'en_proceso', 'resuelto', 'cerrado'] as $status)
                            <option value="{{ $status }}" @selected(old('estado', $ticket->estado) === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                    <button class="admin-btn">Guardar y notificar</button>
                </div>
            </form>
        </section>
    @empty
        <section class="admin-panel">No hay tickets de soporte para estos filtros.</section>
    @endforelse

    <div class="admin-pagination">{{ $items->links() }}</div>
@endsection
