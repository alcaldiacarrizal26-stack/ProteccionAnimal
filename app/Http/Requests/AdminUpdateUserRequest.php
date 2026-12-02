<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class AdminUpdateUserRequest extends PortalFormRequest
{
    protected array $roles = ['administrador'];

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(['ciudadano', 'director', 'administrador'])],
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'telefono' => ['nullable', 'regex:/^04[0-9]{9}$/'],
        ];
    }
}
