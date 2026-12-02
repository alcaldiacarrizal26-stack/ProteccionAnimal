<?php

namespace App\Http\Requests;

class StoreCampaignRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return [
            'tipo' => ['required', 'string', 'max:30'],
            'fecha' => ['required', 'date'],
            'hora' => ['required', 'date_format:H:i'],
            'lugar' => ['required', 'string', 'max:255'],
            'animales_estimados' => ['required', 'integer', 'min:0', 'max:100000'],
            'cupos_comunitarios' => ['required', 'integer', 'min:0', 'max:100000'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'flyer' => [$this->routeIs('director.campanas.update') ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'flyer.uploaded' => 'No se pudo recibir el flyer. Reduce el tamaño de la imagen y vuelve a intentarlo.',
            'flyer.image' => 'El flyer debe ser una imagen válida.',
            'flyer.mimes' => 'El flyer debe estar en formato JPG, JPEG, PNG o WebP.',
            'flyer.max' => 'El flyer no puede superar los 5 MB.',
        ];
    }
}
