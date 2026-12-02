<?php

namespace App\Services;

use App\Models\CitizenRequest;
use App\Models\PortalNotification;
use App\Models\RequestStatus;
use App\Models\RequestType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CitizenRequestSubmissionService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array|null>  $uploads
     */
    public function create(User $owner, array $data, array $uploads): CitizenRequest
    {
        $requestType = RequestType::where('codigo', $data['tipo'])->firstOrFail();
        $requestStatus = RequestStatus::where('codigo', 'pendiente')->firstOrFail();
        $filePaths = [];

        try {
            foreach ($uploads as $key => $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $path = $file->store('ciudadanos/'.$owner->id.'/solicitudes', 'local');
                    if ($path === false) {
                        throw new \RuntimeException("No se pudo guardar el archivo {$key} de la solicitud.");
                    }
                    $filePaths[$key] = $path;
                }
            }

            unset($data['_token']);
            foreach (array_keys($filePaths) as $key) {
                unset($data[$key]);
            }

            $request = DB::transaction(function () use ($owner, $requestType, $requestStatus, $data, $filePaths): CitizenRequest {
                $citizenRequest = CitizenRequest::create([
                    'user_id' => $owner->id,
                    'request_type_id' => $requestType->id,
                    'status_id' => $requestStatus->id,
                    'numero_solicitud' => 'SOL-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
                    'datos' => $data,
                    'documentos' => $filePaths,
                ]);

                PortalNotification::create([
                    'user_id' => $owner->id,
                    'titulo' => 'Solicitud recibida',
                    'mensaje' => 'Tu solicitud '.$citizenRequest->numero_solicitud.' fue registrada y está pendiente de revisión.',
                    'tipo' => 'solicitud',
                    'url' => route('ciudadano.solicitudes'),
                ]);

                return $citizenRequest;
            });
        } catch (Throwable $exception) {
            foreach ($filePaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return $request;
    }
}
