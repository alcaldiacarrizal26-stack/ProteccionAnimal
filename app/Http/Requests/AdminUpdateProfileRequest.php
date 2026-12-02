<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;

class AdminUpdateProfileRequest extends PortalFormRequest
{
    protected array $roles = ['administrador'];

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'telefono' => ['nullable', 'regex:/^04[0-9]{9}$/'],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
        ];
    }

    public function messages(): array
    {
        return ['password.confirmed' => 'Las contraseñas no coinciden.'];
    }
}
