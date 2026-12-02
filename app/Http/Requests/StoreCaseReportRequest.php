<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCaseReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ciudadano';
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in([
                'Maltrato animal',
                'Animal abandonado',
                'Animal en peligro',
                'Animal enfermo o herido',
                'Tenencia irresponsable',
                'Otro',
            ])],
            'ubicacion' => ['required', 'string', 'max:500'],
            'descripcion' => ['required', 'string', 'max:4000'],
            'evidencias' => ['required', 'array', 'min:1', 'max:3'],
            'evidencias.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'evidencias.*.uploaded' => 'No se pudo recibir la imagen. Reduce su tamaño y vuelve a intentarlo.',
            'evidencias.*.image' => 'Cada evidencia debe ser una imagen válida.',
            'evidencias.*.mimes' => 'Las evidencias deben estar en formato JPG, JPEG, PNG o WebP.',
            'evidencias.*.max' => 'Cada evidencia no puede superar los 10 MB.',
        ];
    }
}
