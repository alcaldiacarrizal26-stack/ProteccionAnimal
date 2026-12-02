<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateCitizenRequestStatusRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(['aprobada', 'rechazada', 'pendiente'])],
            'motivo_rechazo' => ['required_if:estado,rechazada', 'nullable', 'string', 'max:2000'],
        ];
    }
}
