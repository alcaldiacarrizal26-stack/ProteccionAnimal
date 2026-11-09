@extends('citizen.layout')
@section('title', 'Registrar animal')
@section('portal-content')
<div class="page-heading">
    <div>
        <span class="eyebrow">MIS ANIMALES / NUEVO REGISTRO</span>
        <h1>Registrar un animal</h1>
        <p>Los datos del dueño se toman de tu cuenta. El tamaño máximo es {{ number_format($maxFileBytes / 1048576, 1, ',', '.') }} MB por archivo y {{ number_format($maxTotalBytes / 1048576, 1, ',', '.') }} MB en total. Las imágenes se comprimen automáticamente; los PDF no se comprimen.</p>
    </div>
    <a class="btn-secondary" href="{{ route('ciudadano.animales') }}">← Volver</a>
</div>

<form
    class="panel-card form-card"
    id="animalRegistrationForm"
    data-max-file-bytes="{{ $maxFileBytes }}"
    data-max-total-bytes="{{ $maxTotalBytes }}"
    data-upload-error="animalUploadError"
    method="POST"
    action="{{ route('ciudadano.animales.store') }}"
    enctype="multipart/form-data"
>
    @csrf
    <div id="animalUploadError" class="flash-error" role="alert" hidden></div>

    <h2>Información del animal</h2>
    <div class="form-grid">
        <label>Nombre del animal *
            <input name="nombre" required maxlength="100" value="{{ old('nombre') }}">
        </label>
        <label>Especie *
            <select name="especie" required>
                <option value="">Seleccionar</option>
                @foreach(['Canino', 'Felino', 'Ave', 'Conejo', 'Otro'] as $v)
                    <option @selected(old('especie') === $v)>{{ $v }}</option>
                @endforeach
            </select>
        </label>
        <label>Raza
            <input name="raza" maxlength="100" value="{{ old('raza') }}">
        </label>
        <div class="form-pair">
            <label>Edad *
                <input name="edad_valor" type="number" min="0" max="100" required value="{{ old('edad_valor') }}">
            </label>
            <label>Unidad *
                <select name="edad_unidad">
                    <option value="meses">Meses</option>
                    <option value="años">Años</option>
                </select>
            </label>
        </div>
        <label>Sexo *
            <select name="sexo" required>
                <option value="">Seleccionar</option>
                <option>Macho</option>
                <option>Hembra</option>
                <option>No determinado</option>
            </select>
        </label>
        <div class="form-pair">
            <label>Peso *
                <input name="peso_valor" type="number" min="0.01" max="99999.99" step="0.01" required value="{{ old('peso_valor') }}">
            </label>
            <label>Unidad *
                <select name="peso_unidad">
                    <option value="kg">kg</option>
                    <option value="g">g</option>
                </select>
            </label>
        </div>
        <label>Color *
            <input name="color" required maxlength="80" value="{{ old('color') }}">
        </label>
        <label>¿Está esterilizado? *
            <select name="esterilizado" required>
                <option value="">Seleccionar</option>
                <option value="1">Sí</option>
                <option value="0">No</option>
            </select>
        </label>
        <label class="span-2">Patologías / observaciones
            <textarea name="patologias" rows="3" maxlength="3000" placeholder="Indica enfermedades conocidas, alergias u observaciones">{{ old('patologias') }}</textarea>
        </label>
        <label class="span-2">Dirección donde habita el animal *
            <textarea name="direccion" rows="2" required maxlength="500">{{ old('direccion') }}</textarea>
        </label>
        <label>Fotografía del animal *
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
            <small>JPG, PNG o WEBP</small>
        </label>
    </div>

    <hr>
    <h2>Documentos obligatorios</h2>
    <p class="muted">Los documentos se guardan de forma privada y solo tú y personal autorizado podrán consultarlos.</p>
    <div class="form-grid">
        <label>Cédula de identidad *
            <input type="file" name="cedula" accept="image/jpeg,image/png,application/pdf" required>
            <small>Imagen o PDF</small>
        </label>
        <label>Constancia de residencia *
            <input type="file" name="residencia" accept="image/jpeg,image/png,application/pdf" required>
            <small>Imagen o PDF</small>
        </label>
        <label>Constancia de vacunas *
            <input type="file" name="vacunas" accept="image/jpeg,image/png,application/pdf" required>
            <small>Imagen o PDF</small>
        </label>
    </div>
    <div class="form-actions">
        <a class="btn-secondary" href="{{ route('ciudadano.animales') }}">Cancelar</a>
        <button class="btn-primary" type="submit">Guardar registro →</button>
    </div>
</form>
@endsection
