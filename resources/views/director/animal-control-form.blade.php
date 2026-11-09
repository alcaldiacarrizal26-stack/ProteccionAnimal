@extends('director.layout')
@section('title', 'Registrar control del animal')
@section('content')
<div class="d-head">
    <div>
        <h1>{{ $kind === 'rabia' ? 'Control integral de la rabia' : ($kind === 'esterilizaciones' ? 'Control de esterilizaciones' : 'Control de atención veterinaria') }}</h1>
        <div class="muted">Registro del animal seleccionado</div>
    </div>
    <a class="d-btn secondary" href="{{ route('director.censo.control.' . ($kind === 'rabia' ? 'rabia' : ($kind === 'esterilizaciones' ? 'esterilizaciones' : 'veterinaria'))) }}">← Volver a resultados</a>
</div>

@if (session('status'))<div class="d-alert success" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="d-alert error" role="alert"><strong>Revisa los siguientes campos:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="d-panel">
    <h2>Animal seleccionado</h2>
    <div class="d-kv"><span>Registro</span><b>{{ $animal->numero_planilla }}</b></div>
    <div class="d-kv"><span>Nombre</span><b>{{ $animal->nombre }}</b></div>
    <div class="d-kv"><span>Especie</span><b>{{ $animal->especie }}</b></div>
    <div class="d-kv"><span>Sexo</span><b>{{ $animal->sexo }}</b></div>
    <div class="d-kv"><span>Proteccionista / dueño</span><b>{{ trim(($animal->cuidador_nombre ?? '') . ' ' . ($animal->cuidador_apellido ?? '')) ?: trim(($animal->user?->nombre ?? '') . ' ' . ($animal->user?->apellido ?? '')) }}</b></div>
    <div class="d-kv"><span>Cédula</span><b>{{ $animal->cuidador_cedula ?: ($animal->user?->cedula ?: 'No registrada') }}</b></div>
</section>

<section class="d-panel">
@if ($kind === 'rabia')
    <h2>Registrar vacunación antirrábica</h2>
    <form class="d-form" method="POST" action="{{ route('director.censo.rabia.store', $animal) }}">
        @csrf
        <label>Fecha de vacunación *<input type="date" name="vaccinated_at" required max="{{ today()->format('Y-m-d') }}" value="{{ old('vaccinated_at', today()->format('Y-m-d')) }}"></label>
        <label>Nombre de la vacuna *<input name="vaccine_name" maxlength="180" required value="{{ old('vaccine_name') }}"></label>
        <label class="full">Entidad de salud o jornada *<input name="health_entity" maxlength="220" required value="{{ old('health_entity') }}"></label>
        <div class="full"><button class="d-btn" type="submit">Guardar vacunación</button></div>
    </form>
@elseif ($kind === 'esterilizaciones')
    <h2>Registrar esterilización</h2>
    <form class="d-form" method="POST" enctype="multipart/form-data" action="{{ route('director.censo.esterilizaciones.store', $animal) }}">
        @csrf
        <label>Fecha de esterilización *<input type="date" name="sterilized_at" required max="{{ today()->format('Y-m-d') }}" value="{{ old('sterilized_at', today()->format('Y-m-d')) }}"></label>
        <label>Comprobante * (JPG, PNG o PDF; máximo 5 MB)<input type="file" name="comprobante" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required></label>
        <label class="full">Observaciones<textarea name="notes" rows="4" maxlength="2000">{{ old('notes') }}</textarea></label>
        <div class="full"><button class="d-btn" type="submit">Guardar esterilización</button></div>
    </form>
@else
    <h2>Registrar atención veterinaria</h2>
    <form class="d-form" method="POST" enctype="multipart/form-data" action="{{ route('director.censo.atenciones-veterinarias.store', $animal) }}">
        @csrf
        <label>Fecha de atención *<input type="date" name="attended_at" required max="{{ today()->format('Y-m-d') }}" value="{{ old('attended_at', today()->format('Y-m-d')) }}"></label>
        <label>Profesional veterinario *<input name="veterinarian" maxlength="180" required value="{{ old('veterinarian') }}"></label>
        <label class="full">Motivo de consulta *<input name="reason" maxlength="180" required value="{{ old('reason') }}"></label>
        <label class="full">Diagnóstico<textarea name="diagnosis" rows="3" maxlength="3000">{{ old('diagnosis') }}</textarea></label>
        <label class="full">Tratamiento e indicaciones *<textarea name="treatment" rows="4" maxlength="4000" required>{{ old('treatment') }}</textarea></label>
        <label class="full">Documento de respaldo opcional (JPG, PNG o PDF; máximo 5 MB)<input type="file" name="document" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"></label>
        <div class="full"><button class="d-btn" type="submit">Guardar atención veterinaria</button></div>
    </form>
@endif
</section>
@endsection
