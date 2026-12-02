<?php

namespace App\Services;

use App\Models\Campaign;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CampaignManagementService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, UploadedFile $flyer): Campaign
    {
        $path = $flyer->store('campanas', 'public');
        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el flyer de la campaña.');
        }

        try {
            return Campaign::create($this->campaignAttributes($data) + [
                'estado' => 'publicada',
                'imagen_path' => $path,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Campaign $campaign, array $data, ?UploadedFile $flyer): void
    {
        $path = $flyer?->store('campanas', 'public');
        if ($flyer && $path === false) {
            throw new RuntimeException('No se pudo guardar el flyer de la campaña.');
        }

        $oldPath = $campaign->imagen_path;

        try {
            $campaign->update($this->campaignAttributes($data) + [
                'imagen_path' => $path ?: $oldPath,
            ]);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        if ($path && $oldPath && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function campaignAttributes(array $data): array
    {
        return [
            'titulo' => $data['tipo'],
            'tipo' => $data['tipo'],
            'descripcion' => $data['descripcion'],
            'fecha_inicio' => $data['fecha'],
            'fecha_fin' => $data['fecha'],
            'hora' => $data['hora'],
            'ubicacion' => $data['lugar'],
            'animales_estimados' => $data['animales_estimados'],
            'cupos_comunitarios' => $data['cupos_comunitarios'],
        ];
    }
}
