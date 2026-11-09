@extends('director.layout')

@section('title', isset($campaign) ? 'Editar campaña' : 'Nueva campaña')

@section('content')
<div class="d-head">
    <div>
        <h1>{{ isset($campaign) ? 'Editar campaña' : 'Publicar campaña' }}</h1>
        <div class="muted">El flyer se mostrará en la landing mientras la campaña esté publicada y vigente.</div>
    </div>
    <a class="d-btn secondary" href="{{ route('director.campanas') }}">← Campañas</a>
</div>

<section class="d-panel">
    @if (isset($campaign) && $campaign->imagen_path)
        <div class="campaign-current-flyer">
            <span class="muted">Flyer actual</span>
            <img src="{{ asset('storage/'.$campaign->imagen_path) }}" alt="Flyer actual de {{ $campaign->titulo }}">
        </div>
    @endif
    <form class="d-form" method="POST" enctype="multipart/form-data" action="{{ isset($campaign) ? route('director.campanas.update', $campaign) : route('director.campanas.store') }}">
        @csrf
        @isset($campaign) @method('PATCH') @endisset
        <label>Tipo de campaña *
            <input name="tipo" required maxlength="30" placeholder="Ej. Jornada de vacunación" value="{{ old('tipo', $campaign->tipo ?? '') }}">
        </label>
        <label>Fecha *
            <input type="date" name="fecha" required @if (!isset($campaign)) min="{{ today()->format('Y-m-d') }}" @endif value="{{ old('fecha', isset($campaign) ? $campaign->fecha_inicio?->format('Y-m-d') : '') }}">
        </label>
        <label>Hora *
            <input type="time" name="hora" required value="{{ old('hora', $campaign->hora ?? '') }}">
        </label>
        <label>Lugar *
            <input name="lugar" required maxlength="255" value="{{ old('lugar', $campaign->ubicacion ?? '') }}">
        </label>
        <label>Animales estimados *
            <input type="number" name="animales_estimados" min="0" required value="{{ old('animales_estimados', $campaign->animales_estimados ?? 0) }}">
        </label>
        <label>Cupos comunitarios *
            <input type="number" name="cupos_comunitarios" min="0" required value="{{ old('cupos_comunitarios', $campaign->cupos_comunitarios ?? 0) }}">
        </label>
        <label class="full">Descripción *
            <textarea name="descripcion" required maxlength="5000">{{ old('descripcion', $campaign->descripcion ?? '') }}</textarea>
        </label>
        <label class="full">Flyer {{ isset($campaign) ? '(opcional; JPG, PNG o WEBP, máximo 5 MB)' : '* (JPG, PNG o WEBP, máximo 5 MB)' }}
            <input type="file" name="flyer" accept="image/jpeg,image/png,image/webp" @required(!isset($campaign))>
        </label>
        <div class="full">
            <button class="d-btn" type="submit">{{ isset($campaign) ? 'Guardar cambios' : 'Publicar campaña' }}</button>
        </div>
    </form>
</section>
@endsection
