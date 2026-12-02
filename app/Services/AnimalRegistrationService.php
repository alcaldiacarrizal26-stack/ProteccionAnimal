<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AnimalRegistrationService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile>  $uploads
     */
    public function create(User $owner, array $data, array $uploads): Animal
    {
        $paths = [];

        try {
            foreach (['foto' => 'foto_path', 'cedula' => 'cedula_path', 'residencia' => 'residencia_path', 'vacunas' => 'vacunas_path'] as $key => $column) {
                $path = $uploads[$key]->store('ciudadanos/'.$owner->id.'/animales', 'local');
                if ($path === false) {
                    throw new RuntimeException("No se pudo guardar el archivo {$key} del animal.");
                }
                $paths[$column] = $path;
            }

            $animal = new Animal;
            $animal->user_id = $owner->id;
            $animal->nombre = $data['nombre'];
            $animal->especie = $data['especie'];
            $animal->raza = $data['raza'] ?? null;
            $animal->edad_valor = (int) $data['edad_valor'];
            $animal->edad_unidad = $data['edad_unidad'];
            $animal->sexo = $data['sexo'];
            $animal->peso_valor = $data['peso_valor'];
            $animal->peso_unidad = $data['peso_unidad'];
            $animal->color = $data['color'];
            $animal->esterilizado = (bool) $data['esterilizado'];
            $animal->patologias = $data['patologias'] ?? null;
            $animal->direccion = $data['direccion'];
            $animal->foto_path = $paths['foto_path'];
            $animal->cedula_path = $paths['cedula_path'];
            $animal->residencia_path = $paths['residencia_path'];
            $animal->vacunas_path = $paths['vacunas_path'];
            $animal->numero_planilla = 'PA-'.now()->format('Y').'-'.Str::upper(Str::random(8));
            $animal->save();
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return $animal;
    }
}
