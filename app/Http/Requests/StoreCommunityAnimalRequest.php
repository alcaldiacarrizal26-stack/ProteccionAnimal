<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreCommunityAnimalRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return [
            'nombre' => ['nullable', 'string', 'max:100'],
            'especie' => ['required', Rule::in(['Canino', 'Felino', 'Ave', 'Conejo', 'Otro'])],
            'sexo' => ['required', Rule::in(['Macho', 'Hembra', 'No determinado'])],
            'edad_valor' => ['nullable', 'integer', 'min:0', 'max:100'],
            'edad_unidad' => ['nullable', Rule::in(['meses', 'años'])],
            'peso_valor' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'peso_unidad' => ['nullable', Rule::in(['g', 'kg'])],
            'color' => ['nullable', 'string', 'max:80'],
            'esterilizado' => ['required', 'boolean'],
            'patologias' => ['nullable', 'string', 'max:3000'],
            'direccion' => ['required', 'string', 'max:500'],
            'cuidador_nombre' => ['required', 'string', 'max:100'],
            'cuidador_apellido' => ['required', 'string', 'max:100'],
            'cuidador_cedula' => ['required', 'regex:/^[VE]-[0-9]{1,8}$/i'],
            'cuidador_telefono' => ['required', 'regex:/^04[0-9]{9}$/'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return ['edad_valor.integer' => 'La edad debe ser un número entero.'];
    }
}
