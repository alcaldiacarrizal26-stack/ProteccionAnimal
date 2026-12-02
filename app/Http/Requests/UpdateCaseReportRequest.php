<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateCaseReportRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(['resuelto', 'rechazada', 'pendiente'])],
            'motivo_rechazo' => ['required_if:estado,rechazada', 'nullable', 'string', 'max:2000'],
        ];
    }
}
