<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'tipo_cedula' => ['required', 'in:V,E'],
            'numero_cedula' => ['required', 'regex:/^[0-9]{1,8}$/', function ($attribute, $value, $fail): void {
                if (User::where('cedula', $this->input('tipo_cedula').'-'.$value)->exists()) {
                    $fail('Esta cédula ya está registrada.');
                }
            }],
            'telefono' => ['required', 'regex:/^04[0-9]{9}$/'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
            'acepto_politicas' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'acepto_politicas.accepted' => 'Debes aceptar las políticas de privacidad.',
            'numero_cedula.regex' => 'La cédula debe contener entre 1 y 8 números.',
            'telefono.regex' => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
        ];
    }
}
