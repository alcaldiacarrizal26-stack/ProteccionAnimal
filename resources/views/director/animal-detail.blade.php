@extends('director.layout')

@section('title', 'Detalle del animal')

@section('content')
<div class="d-head">
    <div>
        <h1>Ficha del animal</h1>
        <div class="muted">Censo · {{ $animal->numero_planilla }}</div>
    </div>
    <a class="d-btn secondary" href="{{ route('director.censo') }}">← Volver al censo</a>
</div>

<div class="d-detail">
    <section class="d-panel">
        <h2>{{ $animal->nombre }}</h2>
        @if ($animal->foto_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($animal->foto_path))
            <img src="{{ route('director.censo.foto', $animal) }}" alt="Foto de {{ $animal->nombre }}" style="width:100%;max-width:340px;max-height:260px;object-fit:cover;border-radius:12px;margin-bottom:15px">
        @endif
        @foreach (['especie' => 'Especie', 'sexo' => 'Sexo', 'edad_valor' => 'Edad', 'peso_valor' => 'Peso', 'color' => 'Color', 'patologias' => 'Patologías', 'direccion' => 'Dirección / sector', 'numero_planilla' => 'Número de registro'] as $key => $label)
            <div class="d-kv">
                <span>{{ $label }}</span>
                <b>{{ $animal->$key ?: 'No indicado' }} @if ($key === 'edad_valor'){{ $animal->edad_unidad }}@elseif ($key === 'peso_valor'){{ $animal->peso_unidad }}@endif</b>
            </div>
        @endforeach
        <div class="d-kv">
            <span>Esterilizado</span>
            <b><span class="d-pill {{ $animal->esterilizado ? 'resuelto' : 'pendiente' }}">{{ $animal->esterilizado ? 'Sí' : 'No' }}</span></b>
        </div>
    </section>

    <section class="d-panel">
        <h2>Cuidador / registro</h2>
        <div class="d-kv"><span>Nombre</span><b>{{ $animal->cuidador_nombre ?: $animal->user?->nombre }} {{ $animal->cuidador_apellido ?: $animal->user?->apellido }}</b></div>
        <div class="d-kv"><span>Cédula</span><b>{{ $animal->cuidador_cedula ?: ($animal->user?->cedula ?: 'No registrada') }}</b></div>
        <div class="d-kv"><span>Teléfono</span><b>{{ $animal->cuidador_telefono ?: ($animal->user?->telefono ?: 'No registrado') }}</b></div>
        <div class="d-kv"><span>Fecha de registro</span><b>{{ $animal->created_at->format('d/m/Y') }}</b></div>

        <div class="animal-controls">
            <h3>Control Veterinaria</h3>
            @forelse ($records as $record)
                <details class="animal-control">
                    <summary>
                        <span class="animal-control-icon" aria-hidden="true">
                            @if ($record['type'] === 'Esterilización')⚕@elseif ($record['type'] === 'Vacunación antirrábica')◉@else✚@endif
                        </span>
                        <span class="animal-control-label">
                            <b>{{ $record['type'] }}</b>
                            <small>{{ $record['date']->format('d/m/Y') }} · {{ $record['title'] }}</small>
                        </span>
                        <span class="animal-control-chevron" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="animal-control-details">
                        @if ($record['veterinarian'])
                            <p><b>Profesional veterinario:</b> {{ $record['veterinarian'] }}</p>
                        @endif
                        @if ($record['diagnosis'])
                            <p><b>Diagnóstico:</b> {{ $record['diagnosis'] }}</p>
                        @endif
                        @if ($record['treatment'])
                            <p><b>Tratamiento / información:</b> {{ $record['treatment'] }}</p>
                        @endif
                        @if ($record['notes'])
                            <p><b>Observaciones:</b> {{ $record['notes'] }}</p>
                        @endif
                        @if ($record['document_url'])
                            <a class="d-btn secondary" href="{{ $record['document_url'] }}" target="_blank" rel="noopener noreferrer">▧ Ver documento o planilla ↗</a>
                        @else
                            <p class="muted">No se adjuntó un documento para este control.</p>
                        @endif
                    </div>
                </details>
            @empty
                <p class="muted">Aún no hay controles veterinarios registrados para este animal.</p>
            @endforelse
        </div>
    </section>
</div>


@endsection
