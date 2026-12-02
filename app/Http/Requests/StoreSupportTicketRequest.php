<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreSupportTicketRequest extends PortalFormRequest
{
    protected array $roles = ['ciudadano', 'director'];

    public function rules(): array
    {
        return [
            'asunto' => ['required', 'string', 'max:180'],
            'tipo_falla' => ['required', Rule::in([
                'Acceso al sistema',
                'Error al cargar información',
                'Problema con un formulario',
                'Problema de rendimiento',
                'Error en reportes',
                'Otro problema',
            ])],
            'descripcion' => ['required', 'string', 'max:4000'],
        ];
    }
}
