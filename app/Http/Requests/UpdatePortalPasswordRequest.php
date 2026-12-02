<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;

class UpdatePortalPasswordRequest extends PortalFormRequest
{
    protected array $roles = ['ciudadano', 'director', 'administrador'];

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => 'La contraseña actual es incorrecta.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ];
    }
}
