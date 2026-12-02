<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdatePortalEmailRequest extends PortalFormRequest
{
    protected array $roles = ['ciudadano', 'director', 'administrador'];

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
                'max:255',
                'lowercase',
                Rule::unique('users', 'email')->ignore($this->user()->id),
                Rule::unique('users', 'pending_email')->ignore($this->user()->id),
            ],
            'current_password' => ['required', 'current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Este correo electrónico ya está registrado o pendiente de confirmación por otra cuenta.',
            'current_password.current_password' => 'La contraseña actual es incorrecta.',
        ];
    }
}
