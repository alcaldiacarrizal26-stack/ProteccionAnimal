<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminStoreUserRequest extends PortalFormRequest
{
    protected array $roles = ['administrador'];

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'tipo_cedula' => ['required', Rule::in(['V', 'E'])],
            'numero_cedula' => ['required', 'regex:/^[0-9]{1,8}$/'],
            'telefono' => ['required', 'regex:/^04[0-9]{9}$/'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['ciudadano', 'director', 'administrador'])],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
        ];
    }

    public function messages(): array
    {
        return [
            'numero_cedula.regex' => 'La cédula debe contener entre 1 y 8 números.',
            'telefono.regex' => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }
}
