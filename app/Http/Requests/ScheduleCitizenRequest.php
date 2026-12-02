<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ScheduleCitizenRequest extends PortalFormRequest
{
    protected array $roles = ['director', 'administrador'];

    public function rules(): array
    {
        $action = $this->input('action');
        $rules = [
            'action' => ['required', Rule::in(['inspeccion', 'inspeccion_realizada', 'cita'])],
        ];

        if ($action === 'inspeccion') {
            $rules += [
                'fecha_inspeccion' => ['required', 'date', 'after_or_equal:today'],
                'hora_inspeccion' => ['required', 'date_format:H:i'],
            ];
        } elseif ($action === 'cita') {
            $rules += [
                'fecha_cita' => ['required', 'date', 'after_or_equal:today'],
                'hora_cita' => ['required', 'date_format:H:i'],
            ];
        }

        return $rules;
    }
}
