<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ciudadano';
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'especie' => ['required', Rule::in(['Canino', 'Felino', 'Ave', 'Conejo', 'Otro'])],
            'raza' => ['nullable', 'string', 'max:100'],
            'edad_valor' => ['required', 'integer', 'min:0', 'max:100'],
            'edad_unidad' => ['required', Rule::in(['meses', 'años'])],
            'sexo' => ['required', Rule::in(['Macho', 'Hembra', 'No determinado'])],
            'peso_valor' => ['required', 'numeric', 'min:0.01', 'max:99999.99', 'decimal:0,2'],
            'peso_unidad' => ['required', Rule::in(['g', 'kg'])],
            'color' => ['required', 'string', 'max:80'],
            'esterilizado' => ['required', 'boolean'],
            'patologias' => ['nullable', 'string', 'max:3000'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'direccion' => ['required', 'string', 'max:500'],
            'cedula' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'residencia' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'vacunas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
