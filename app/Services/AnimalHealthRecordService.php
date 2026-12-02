<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\AnimalRabiesVaccination;
use App\Models\AnimalSterilization;
use App\Models\AnimalVeterinaryAttention;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AnimalHealthRecordService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function recordSterilization(
        Animal $animal,
        User $recordedBy,
        array $data,
        UploadedFile $document,
    ): AnimalSterilization {
        $path = $document->store('censo/'.$animal->id.'/esterilizaciones', 'local');
        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el comprobante de esterilización.');
        }

        try {
            return DB::transaction(function () use ($animal, $recordedBy, $data, $path): AnimalSterilization {
                $record = $animal->sterilizations()->create([
                    'recorded_by' => $recordedBy->id,
                    'sterilized_at' => $data['sterilized_at'],
                    'document_path' => $path,
                    'notes' => $data['notes'] ?? null,
                ]);
                if (! $animal->esterilizado) {
                    $animal->forceFill(['esterilizado' => true])->save();
                }

                return $record;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordVeterinaryAttention(
        Animal $animal,
        User $recordedBy,
        array $data,
        ?UploadedFile $document,
    ): AnimalVeterinaryAttention {
        $path = $document?->store('censo/'.$animal->id.'/atenciones-veterinarias', 'local');
        if ($document && $path === false) {
            throw new RuntimeException('No se pudo guardar el adjunto de la atención veterinaria.');
        }

        try {
            $attention = $animal->veterinaryAttentions()->create([
                'recorded_by' => $recordedBy->id,
                'attended_at' => $data['attended_at'],
                'veterinarian' => $data['veterinarian'],
                'reason' => $data['reason'],
                'diagnosis' => $data['diagnosis'] ?? null,
                'treatment' => $data['treatment'],
                'notes' => $data['notes'] ?? null,
                'document_path' => $path,
            ]);

            return $attention;
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordRabiesVaccination(
        Animal $animal,
        User $recordedBy,
        array $data,
    ): AnimalRabiesVaccination {
        $vaccination = $animal->rabiesVaccinations()->create($data + ['registered_by' => $recordedBy->id]);

        return $vaccination;
    }
}
