<?php

namespace App\Http\Requests;

class StoreVeterinaryAttentionRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return [
            'attended_at' => ['required', 'date', 'before_or_equal:today'],
            'veterinarian' => ['required', 'string', 'max:180'],
            'reason' => ['required', 'string', 'max:180'],
            'diagnosis' => ['nullable', 'string', 'max:3000'],
            'treatment' => ['required', 'string', 'max:4000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'attended_at.before_or_equal' => 'La fecha de atención no puede ser futura.',
            'document.uploaded' => 'No se pudo recibir el adjunto. Reduce el tamaño del archivo y vuelve a intentarlo.',
            'document.file' => 'El adjunto debe ser un archivo válido.',
            'document.mimes' => 'El adjunto debe ser JPG, PNG o PDF.',
            'document.max' => 'El adjunto no puede superar los 5 MB.',
        ];
    }
}
