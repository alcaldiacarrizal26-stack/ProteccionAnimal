@extends('citizen.layout')
@section('title', 'Reportar casos')
@section('portal-content')
<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">.status-pill.report-pending{background:#fff0c2;color:#8a5a00}.status-pill.report-resolved{background:#d9f7e8;color:#087443}.status-pill.report-rejected{background:#ffe0e0;color:#a32222}</style>
<div class="page-heading">
    <div>
        <span class="eyebrow">PROTECCIÓN Y BIENESTAR ANIMAL</span>
        <h1>Reportar un caso</h1>
        <p>Ayúdanos a actuar frente a situaciones que pongan en riesgo a los animales.</p>
    </div>
</div>
<div class="content-grid">
    <form class="panel-card form-card" method="POST" enctype="multipart/form-data" action="{{ route('ciudadano.reportes.store') }}"
        id="caseReportForm" data-max-file-bytes="{{ $maxFileBytes }}" data-max-total-bytes="{{ $maxTotalBytes }}" data-upload-error="reportUploadError">
        @csrf
        <h2>Datos del caso</h2>
        <label>Tipo de caso *
            <select name="tipo" required>
                <option value="">Selecciona el tipo de caso</option>
                @foreach (['Maltrato animal', 'Animal abandonado', 'Animal en peligro', 'Animal enfermo o herido', 'Tenencia irresponsable', 'Otro'] as $v)
                    <option @selected(old('tipo') === $v)>{{ $v }}</option>
                @endforeach
            </select>
        </label>
        <label>Ubicación *
            <textarea name="ubicacion" rows="2" required maxlength="500" placeholder="Dirección, sector, referencias…">{{ old('ubicacion') }}</textarea>
        </label>
        <label>Descripción del caso *
            <textarea name="descripcion" rows="5" required maxlength="4000" placeholder="Describe qué sucede, cuántos animales están involucrados y cualquier detalle útil…">{{ old('descripcion') }}</textarea>
        </label>
        <label>Evidencia fotográfica *
            <input type="file" name="evidencias[]" accept="image/jpeg,image/png,image/webp" multiple required>
            <small class="muted">Adjunta de 1 a 3 imágenes. Máximo {{ number_format($maxFileBytes / 1048576, 1, ',', '.') }} MB por imagen y {{ number_format($maxTotalBytes / 1048576, 1, ',', '.') }} MB en total; las imágenes se comprimen automáticamente.</small>
        </label>
        <small id="reportUploadError" class="rejection-reason" role="alert" hidden></small>
        @foreach ($errors->getMessages() as $field => $messages)
            @if ($field === 'evidencias' || str_starts_with($field, 'evidencias.'))
                @foreach ($messages as $message)<small class="rejection-reason">{{ $message }}</small>@endforeach
            @endif
        @endforeach
        <div class="form-actions"><button class="btn-primary" type="submit">Enviar reporte →</button></div>
        <p class="muted small">Si existe peligro inmediato para una persona o animal, contacta a los servicios de emergencia correspondientes.</p>
    </form>
    <section class="panel-card">
        <div class="section-heading">
            <div><h2>Mis reportes</h2><p>Seguimiento de los casos enviados</p></div>
        </div>
        @forelse ($reports as $item)
            <div class="request-row">
                <span class="status-marker {{ $item->estado === 'rechazada' ? 'rejected' : '' }}"></span>
                <div>
                    <strong>{{ $item->tipo }}</strong>
                    <small>{{ $item->numero_reporte }} · {{ $item->created_at->format('d/m/Y') }}</small>
                    <small>{{ Str::limit($item->ubicacion, 65) }}</small>
                    @if ($item->motivo_rechazo)<small class="rejection-reason">Motivo: {{ $item->motivo_rechazo }}</small>@endif
                </div>
                <span class="status-pill status-{{ $item->estado }} {{ $item->estado === 'pendiente' ? 'report-pending' : ($item->estado === 'resuelto' ? 'report-resolved' : 'report-rejected') }}">{{ ucfirst(str_replace('_', ' ', $item->estado)) }}</span>
            </div>
        @empty
            <p class="muted">Todavía no has reportado casos.</p>
        @endforelse
        {{ $reports->links() }}
    </section>
</div>
@endsection
