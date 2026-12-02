<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCitizenRequest;
use App\Models\CitizenRequest;
use App\Services\CitizenRequestSubmissionService;
use App\Services\UploadLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureCitizen($request);
        $requests = $request->user()->citizenRequests()
            ->with(['animal', 'requestType', 'requestStatus'])
            ->latest()
            ->paginate(8);

        return view('citizen.requests.index', compact('requests'));
    }

    public function create(Request $request, UploadLimits $uploadLimits): View
    {
        $this->ensureCitizen($request);
        $animals = $request->user()->animals()->orderBy('nombre')->get();
        $types = [
            'exhibiciones_eventos' => 'Avales o permisos para exhibiciones y eventos',
            'establecimiento_comercial' => 'Permiso para establecimiento comercial de fauna',
            'animales_peligrosos' => 'Certificado de tenencia de animales potencialmente peligrosos',
            'aval_esterilizacion' => 'Aval Jornada de Esterilización',
        ];
        ['maxFileBytes' => $maxFileBytes, 'maxTotalBytes' => $maxTotalBytes] = $uploadLimits->forForms();

        return view('citizen.requests.create', compact('animals', 'types', 'maxFileBytes', 'maxTotalBytes'));
    }

    public function store(StoreCitizenRequest $request, CitizenRequestSubmissionService $submission): RedirectResponse
    {
        $submission->create($request->user(), $request->validated(), $request->allFiles());

        return redirect()->route('ciudadano.solicitudes')->with('status', 'Solicitud enviada correctamente.');
    }

    public function sheet(Request $request, CitizenRequest $citizenRequest): View
    {
        $this->ensureCitizen($request);
        Gate::authorize('view', $citizenRequest);
        $citizenRequest->load(['user', 'requestType', 'requestStatus']);

        $disk = Storage::disk('local');
        $documents = [];
        foreach ($citizenRequest->documentos ?? [] as $key => $path) {
            abort_unless($disk->exists($path), 404);
            $documents[] = [
                'key' => $key,
                'title' => ucfirst(str_replace('_', ' ', $key)),
                'mime' => $disk->mimeType($path),
                'url' => route('ciudadano.solicitudes.archivo', [$citizenRequest, $key]),
            ];
        }

        return view('citizen.requests.sheet', compact('citizenRequest', 'documents'));
    }

    public function approval(Request $request, CitizenRequest $citizenRequest): View
    {
        $this->ensureCitizen($request);
        Gate::authorize('view', $citizenRequest);
        abort_unless($citizenRequest->user_id === $request->user()->id && $citizenRequest->estado === 'aprobada', 404);

        return view('documents.request-approval', ['item' => $citizenRequest, 'audience' => 'citizen']);
    }

    public function inspectionAval(Request $request, CitizenRequest $citizenRequest): View
    {
        $this->ensureCitizen($request);
        abort_unless(
            Gate::allows('view', $citizenRequest)
            && $citizenRequest->user_id === $request->user()->id
            && $citizenRequest->estado === 'aprobada'
            && data_get($citizenRequest->datos, 'fecha_inspeccion')
            && data_get($citizenRequest->datos, 'hora_inspeccion'),
            404
        );

        return view('citizen.requests.inspection-aval', compact('citizenRequest'));
    }

    public function file(Request $request, CitizenRequest $citizenRequest, string $key)
    {
        $this->ensureCitizen($request);
        Gate::authorize('view', $citizenRequest);
        $path = $citizenRequest->documentos[$key] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path));
    }

    private function ensureCitizen(Request $request): void
    {
        abort_unless($request->user()->role === 'ciudadano', 403, 'Esta sección es exclusiva para ciudadanos.');
    }
}
