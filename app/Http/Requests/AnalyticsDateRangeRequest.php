<?php

namespace App\Http\Requests;

class AnalyticsDateRangeRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        return [
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
        ];
    }
}
