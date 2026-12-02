<?php

namespace App\Http\Requests;

class StoreRabiesVaccinationRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return [
            'vaccinated_at' => ['required', 'date', 'before_or_equal:today'],
            'vaccine_name' => ['required', 'string', 'max:180'],
            'health_entity' => ['required', 'string', 'max:220'],
        ];
    }
}
