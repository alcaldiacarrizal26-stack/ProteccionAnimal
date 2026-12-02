<?php

namespace App\Http\Requests;

class StoreAnimalSterilizationRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return [
            'sterilized_at' => ['required', 'date', 'before_or_equal:today'],
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'sterilized_at.required' => 'Indica la fecha de esterilización.',
            'sterilized_at.before_or_equal' => 'La fecha de esterilización no puede ser futura.',
            'comprobante.required' => 'Adjunta el comprobante de esterilización.',
            'comprobante.uploaded' => 'No se pudo recibir el comprobante. Reduce el tamaño del archivo y vuelve a intentarlo.',
            'comprobante.file' => 'El comprobante debe ser un archivo válido.',
            'comprobante.mimes' => 'El comprobante debe ser JPG, JPEG, PNG o PDF.',
            'comprobante.max' => 'El comprobante no puede superar los 5 MB.',
        ];
    }
}
