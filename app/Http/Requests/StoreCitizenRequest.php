<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCitizenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ciudadano';
    }

    public function rules(): array
    {
        $type = $this->input('tipo');
        $cedula = 'regex:/^[VE]-[0-9]{1,8}$/i';
        $phone = 'regex:/^04[0-9]{9}$/';

        $rules = [
            'tipo' => ['required', Rule::in([
                'exhibiciones_eventos',
                'establecimiento_comercial',
                'animales_peligrosos',
                'aval_esterilizacion',
            ])],
        ];

        if ($type === 'aval_esterilizacion') {
            $rules += [
                'motivo' => ['required', 'string', 'max:2000'],
                'fecha_jornada' => ['required', 'date', 'after_or_equal:today'],
                'horario' => ['required', 'string', 'max:100'],
                'animales_estimados' => ['required', 'integer', 'min:1', 'max:10000'],
                'cupos_comunitarios' => ['required', 'integer', 'min:0', 'max:10000'],
                'telefono' => ['required', $phone],
                'medico_nombre' => ['required', 'string', 'max:80'],
                'medico_apellido' => ['required', 'string', 'max:80'],
                'medico_cedula' => ['required', $cedula],
                'titulo_medico' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
                'colegiacion' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ];
        }

        if ($type === 'exhibiciones_eventos') {
            $rules += [
                'nombre_evento' => ['required', 'string', 'max:180'],
                'tipo_evento' => ['required', Rule::in(['feria', 'recreativa', 'deportiva', 'circense', 'exhibicion', 'otro'])],
                'descripcion_evento' => ['required', 'string', 'max:2500'],
                'fecha_evento' => ['required', 'date', 'after_or_equal:today'],
                'hora_evento' => ['required', 'string', 'max:50'],
                'lugar_evento' => ['required', 'string', 'max:300'],
                'telefono_responsable' => ['required', $phone],
                'cantidad_animales' => ['required', 'integer', 'min:1', 'max:10000'],
                'medidas_bienestar' => ['required', 'string', 'max:2500'],
                'documento_identidad' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
                'plan_evento' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ];
        }

        if ($type === 'establecimiento_comercial') {
            $rules += [
                'tipo_establecimiento' => ['required', Rule::in(['tienda_mascotas', 'clinica_veterinaria', 'peluqueria_canina', 'centro_cria', 'otro'])],
                'empresa' => ['required', 'string', 'max:180'],
                'rif_empresa' => ['required', 'regex:/^[JGVEP]-[0-9]{9}$/i'],
                'calle' => ['required', 'string', 'max:180'],
                'edificio' => ['nullable', 'string', 'max:180'],
                'numero_local' => ['required', 'string', 'max:80'],
                'parroquia' => ['required', 'string', 'max:100'],
                'referencia' => ['nullable', 'string', 'max:300'],
                'responsable_nombre' => ['required', 'string', 'max:100'],
                'responsable_apellido' => ['required', 'string', 'max:100'],
                'responsable_cedula' => ['required', $cedula],
                'telefono_principal' => ['required', $phone],
                'ocupacion' => ['required', Rule::in(['propietario', 'arrendatario', 'comodato'])],
                'documento_ocupacion' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
                'disposicion_desechos' => ['required', 'string', 'max:2000'],
                'limpieza' => ['required', 'string', 'max:2000'],
                'control_plagas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
                'medidas_bienestar' => ['required', 'string', 'max:2500'],
                'rif_documento' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
                'registro_mercantil' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ];
        }

        if ($type === 'animales_peligrosos') {
            $rules += [
                'animal_nombre' => ['required', 'string', 'max:100'],
                'especie' => ['required', 'string', 'max:80'],
                'raza' => ['required', 'string', 'max:100'],
                'sexo' => ['required', Rule::in(['macho', 'hembra', 'no_especificado'])],
                'edad' => ['nullable', 'string', 'max:50'],
                'color' => ['required', 'string', 'max:100'],
                'microchip' => ['nullable', 'string', 'max:100'],
                'direccion' => ['required', 'string', 'max:300'],
                'medidas_seguridad' => ['required', 'string', 'max:2500'],
                'motivo_tenencia' => ['required', 'string', 'max:1500'],
                'telefono_propietario' => ['required', $phone],
                'foto_animal' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
                'vacunacion' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
                'documento_identidad' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'mimes' => 'El archivo adjunto debe ser de tipo: :values.',
            'uploaded' => 'El servidor no pudo recibir el archivo adjunto. Reduce su tamaño y vuelve a intentarlo.',
            'telefono.regex' => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
            'telefono_principal.regex' => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
            'telefono_secundario.regex' => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
            'medico_cedula.regex' => 'La cédula debe comenzar obligatoriamente por V- o E- y contener hasta 8 dígitos.',
            'regente_cedula.regex' => 'La cédula debe comenzar obligatoriamente por V- o E- y contener hasta 8 dígitos.',
            'responsable_identificacion.regex' => 'La identificación debe ser una cédula de hasta 10 dígitos o un RIF válido.',
        ];
    }
}
