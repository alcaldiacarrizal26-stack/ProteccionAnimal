@extends('citizen.layout')

@section('title', 'Campañas disponibles')

@section('portal-content')
<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">.citizen-campaign-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}.citizen-campaign-card{--campaign-accent:#009b8d;border-top:5px solid var(--campaign-accent)}.campaign-card-adopcion{--campaign-accent:#3986c9}.campaign-card-vacunacion{--campaign-accent:#249a68}.campaign-card-esterilizacion{--campaign-accent:#e89528}.campaign-card-otras{--campaign-accent:#8c72c9}.campaign-adopcion{background:#e8f4ff;color:#245b91}.campaign-vacunacion{background:#e4f6ed;color:#14734d}.campaign-esterilizacion{background:#fff0df;color:#a85c12}.campaign-otras{background:#eee8ff;color:#6542a0}@media(max-width:1000px){.citizen-campaign-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.citizen-campaign-grid{grid-template-columns:1fr}}</style>
<div class="page-heading">
    <div>
        <span class="eyebrow">PARTICIPA EN TU COMUNIDAD</span>
        <h1>Campañas disponibles</h1>
        <p>Jornadas e iniciativas de bienestar animal de Carrizal.</p>
    </div>
</div>

<div class="citizen-campaign-grid">
    @forelse ($campaigns as $campaign)
        <article class="citizen-campaign-card campaign-card-{{ $campaign->tipo }}">
            @if ($campaign->imagen_path)
                <img class="citizen-campaign-image" src="{{ asset('storage/'.$campaign->imagen_path) }}" alt="Flyer de {{ $campaign->titulo }}">
            @else
                <div class="citizen-campaign-image citizen-campaign-placeholder" aria-label="Campaña sin imagen">✳</div>
            @endif
            <div class="citizen-campaign-content">
                <span class="campaign-banner campaign-{{ $campaign->tipo }}">{{ ['adopcion' => 'Adopción', 'vacunacion' => 'Vacunación y desparasitación', 'esterilizacion' => 'Esterilización', 'otras' => 'Otras campañas'][$campaign->tipo] ?? 'Campaña' }}</span>
                <h2>{{ $campaign->titulo }}</h2>
                <p>{{ $campaign->descripcion }}</p>
                <div class="campaign-meta">
                    @if ($campaign->fecha_inicio)
                        <span>▦ {{ $campaign->fecha_inicio->format('d/m/Y') }}@if ($campaign->fecha_fin) – {{ $campaign->fecha_fin->format('d/m/Y') }}@endif</span>
                    @else
                        <span>Fecha por anunciar</span>
                    @endif
                    @if ($campaign->hora)
                        <span>◷ {{ $campaign->hora }}</span>
                    @endif
                    @if ($campaign->ubicacion)
                        <span>⌖ {{ $campaign->ubicacion }}</span>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="empty-state span-2">
            <span>✳</span>
            <strong>No hay campañas publicadas</strong>
            <p>Cuando la Dirección publique una jornada, aparecerá aquí.</p>
        </div>
    @endforelse
</div>

{{ $campaigns->links() }}
@endsection
