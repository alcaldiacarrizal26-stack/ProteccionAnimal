<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateCampaignStatusRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return ['estado' => ['required', Rule::in(['cancelada', 'cerrada'])]];
    }
}
