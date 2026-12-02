<?php

namespace App\Services;

use App\Models\CaseReport;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CaseReportSubmissionService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $evidence
     */
    public function create(User $owner, array $data, array $evidence): CaseReport
    {
        $paths = [];

        try {
            foreach ($evidence as $file) {
                $relative = 'reportes/'.$owner->id.'/'.Str::uuid().'.jpg';
                $absolute = Storage::disk('local')->path($relative);
                if (! is_dir(dirname($absolute)) && ! mkdir(dirname($absolute), 0750, true) && ! is_dir(dirname($absolute))) {
                    throw new RuntimeException('No se pudo crear el directorio de evidencias.');
                }

                $paths[] = $relative;
                $this->compressImage($file->getRealPath(), $absolute);
            }

            $report = DB::transaction(function () use ($owner, $data, $paths): CaseReport {
                $caseReport = CaseReport::create([
                    'user_id' => $owner->id,
                    'tipo' => $data['tipo'],
                    'ubicacion' => $data['ubicacion'],
                    'descripcion' => $data['descripcion'],
                    'evidencias' => $paths,
                    'estado' => 'pendiente',
                    'numero_reporte' => 'REP-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
                ]);

                PortalNotification::create([
                    'user_id' => $owner->id,
                    'titulo' => 'Reporte recibido',
                    'mensaje' => 'Tu reporte '.$caseReport->numero_reporte.' fue registrado.',
                    'tipo' => 'reporte',
                    'url' => route('ciudadano.reportes'),
                ]);

                return $caseReport;
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return $report;
    }

    private function compressImage(string $source, string $destination): void
    {
        if (! function_exists('imagecreatefromstring')) {
            $image = file_get_contents($source);
            if ($image === false) {
                throw new RuntimeException('No se pudo leer la imagen.');
            }
            if (file_put_contents($destination, $image) === false) {
                throw new RuntimeException('No se pudo guardar la imagen adjunta.');
            }

            return;
        }

        $data = file_get_contents($source);
        $image = $data === false ? false : @imagecreatefromstring($data);
        if (! $image) {
            throw new RuntimeException('No se pudo procesar una imagen adjunta.');
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 1600 / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $output = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($output, 255, 255, 255);
        imagefill($output, 0, 0, $white);
        imagecopyresampled($output, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        try {
            if (! imagejpeg($output, $destination, 78)) {
                throw new RuntimeException('No se pudo guardar la imagen adjunta.');
            }
        } finally {
            imagedestroy($image);
            imagedestroy($output);
        }
    }
}
