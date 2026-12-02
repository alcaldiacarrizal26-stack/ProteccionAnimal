@extends('citizen.layout')

@section('title', $animal->nombre)

@section('portal-content')
<div class="page-heading">
    <div>
        <span class="eyebrow">DETALLES DEL REGISTRO</span>
        <h1>{{ $animal->nombre }}</h1>
        <p>Planilla {{ $animal->numero_planilla }}</p>
    </div>
    <a class="btn-primary" target="_blank" rel="noopener" href="{{ route('ciudadano.animales.planilla', $animal) }}">Ver / imprimir planilla ↗</a>
</div>

<div class="content-grid">
    <section class="panel-card animal-profile">
        <img class="animal-large" src="{{ route('ciudadano.animales.archivo', [$animal, 'foto']) }}" alt="Foto de {{ $animal->nombre }}">
        <h2>{{ $animal->nombre }}</h2>
        <span class="record-number">{{ $animal->numero_planilla }}</span>
        <div class="detail-list">
            <div><small>Especie</small><strong>{{ $animal->especie }}</strong></div>
            <div><small>Raza</small><strong>{{ $animal->raza ?: 'No indicada' }}</strong></div>
            <div><small>Edad</small><strong>{{ $animal->edad_valor }} {{ $animal->edad_unidad }}</strong></div>
            <div><small>Sexo</small><strong>{{ $animal->sexo }}</strong></div>
            <div><small>Peso</small><strong>{{ number_format((float) $animal->peso_valor, 2) }} {{ $animal->peso_unidad }}</strong></div>
            <div><small>Color</small><strong>{{ $animal->color }}</strong></div>
            <div><small>Esterilizado</small><strong>{{ $animal->esterilizado ? 'Sí' : 'No' }}</strong></div>
            <div><small>Patologías</small><strong>{{ $animal->patologias ?: 'Ninguna indicada' }}</strong></div>
            <div class="span-2"><small>Dirección</small><strong>{{ $animal->direccion }}</strong></div>
        </div>
    </section>

    <section class="panel-card">
        <h2>Documentación adjunta</h2>
        <p class="muted">Tus archivos están protegidos y no tienen enlaces públicos.</p>
        <div class="document-links">
            <a target="_blank" rel="noopener" href="{{ route('ciudadano.animales.archivo', [$animal, 'cedula']) }}">▧ Cédula de identidad <span>Ver archivo ↗</span></a>
            <a target="_blank" rel="noopener" href="{{ route('ciudadano.animales.archivo', [$animal, 'residencia']) }}">▧ Constancia de residencia <span>Ver archivo ↗</span></a>
            <a target="_blank" rel="noopener" href="{{ route('ciudadano.animales.archivo', [$animal, 'vacunas']) }}">▧ Constancia de vacunas <span>Ver archivo ↗</span></a>
        </div>
        <h2 class="animal-health-heading">Historial de salud</h2>
        @forelse ($records as $record)
            <article class="medical-record">
                <div class="medical-record-heading">
                    <time datetime="{{ $record['date']->toDateString() }}">{{ $record['date']->format('d/m/Y') }}</time>
                    <span>{{ $record['type'] }}</span>
                </div>
                <strong>{{ $record['title'] }}</strong>
                @if ($record['veterinarian'])<div class="muted">Profesional: {{ $record['veterinarian'] }}</div>@endif
                @if ($record['diagnosis'])<div>Diagnóstico: {{ $record['diagnosis'] }}</div>@endif
                @if ($record['treatment'])<div>Tratamiento: {{ $record['treatment'] }}</div>@endif
                @if ($record['notes'])<div class="muted">Observaciones: {{ $record['notes'] }}</div>@endif
                @if ($record['document_url'])<a class="text-link" target="_blank" rel="noopener" href="{{ $record['document_url'] }}">Ver documento ↗</a>@endif
            </article>
        @empty
            <p class="muted">No hay registros de salud para este animal.</p>
        @endforelse
    </section>
</div>
@endsection
