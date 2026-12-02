<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class AdminReplyTicketRequest extends PortalFormRequest
{
    protected array $roles = ['administrador'];

    public function rules(): array
    {
        return [
            'respuesta' => ['required', 'string', 'max:5000'],
            'estado' => ['required', Rule::in(['pendiente', 'en_proceso', 'resuelto', 'cerrado'])],
        ];
    }
}
