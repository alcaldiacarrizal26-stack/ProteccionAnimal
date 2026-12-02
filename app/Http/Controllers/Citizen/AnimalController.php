<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnimalRequest;
use App\Models\Animal;
use App\Models\AnimalSterilization;
use App\Models\AnimalVeterinaryAttention;
use App\Services\AnimalRegistrationService;
use App\Services\UploadLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AnimalController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureCitizen($request);
        $animals = $request->user()->animals()->latest()->paginate(8);

        return view('citizen.animals.index', compact('animals'));
    }

    public function create(Request $request, UploadLimits $uploadLimits): View
    {
        $this->ensureCitizen($request);
        ['maxFileBytes' => $maxFileBytes, 'maxTotalBytes' => $maxTotalBytes] = $uploadLimits->forForms();

        return view('citizen.animals.create', compact('maxFileBytes', 'maxTotalBytes'));
    }

    public function store(StoreAnimalRequest $request, AnimalRegistrationService $registration): RedirectResponse
    {
        $registration->create($request->user(), $request->validated(), $request->allFiles());

        return redirect()->route('ciudadano.animales')
            ->with('status', 'Animal registrado correctamente. Ya puedes consultar su planilla.');
    }

    public function show(Request $request, Animal $animal): View
    {
        $this->ensureCitizen($request);
        Gate::authorize('view', $animal);
        $animal->load(['sterilizations', 'veterinaryAttentions', 'rabiesVaccinations']);

        $records = $animal->sterilizations->map(fn ($item) => [
            'type' => 'Esterilización',
            'date' => $item->sterilized_at,
            'title' => 'Procedimiento de esterilización',
            'veterinarian' => null,
            'diagnosis' => null,
            'treatment' => null,
            'notes' => $item->notes,
            'document_url' => route('ciudadano.animales.esterilizacion.archivo', [$animal, $item]),
        ])->concat($animal->veterinaryAttentions->map(fn ($item) => [
            'type' => 'Atención veterinaria',
            'date' => $item->attended_at,
            'title' => $item->reason,
            'veterinarian' => $item->veterinarian,
            'diagnosis' => $item->diagnosis,
            'treatment' => $item->treatment,
            'notes' => $item->notes,
            'document_url' => $item->document_path
                ? route('ciudadano.animales.atencion-veterinaria.archivo', [$animal, $item])
                : null,
        ]))->sortByDesc(fn ($item) => $item['date']->timestamp)->values();

        return view('citizen.animals.show', compact('animal', 'records'));
    }

    public function file(Request $request, Animal $animal, string $file)
    {
        $this->ensureCitizen($request);
        Gate::authorize('view', $animal);
        $columns = [
            'foto' => 'foto_path',
            'cedula' => 'cedula_path',
            'residencia' => 'residencia_path',
            'vacunas' => 'vacunas_path',
        ];
        abort_unless(isset($columns[$file]), 404);
        $path = $animal->{$columns[$file]};
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path));
    }

    public function sterilizationFile(Request $request, Animal $animal, AnimalSterilization $sterilization)
    {
        $this->ensureCitizen($request);
        Gate::authorize('view', $animal);
        abort_unless($sterilization->animal_id === $animal->id, 404);
        abort_unless(Storage::disk('local')->exists($sterilization->document_path), 404);

        return Storage::disk('local')->response($sterilization->document_path, basename($sterilization->document_path));
    }

    public function veterinaryAttentionFile(Request $request, Animal $animal, AnimalVeterinaryAttention $attention)
    {
        $this->ensureCitizen($request);
        Gate::authorize('view', $animal);
        abort_unless($attention->animal_id === $animal->id, 404);
        abort_unless($attention->document_path && Storage::disk('local')->exists($attention->document_path), 404);

        return Storage::disk('local')->response($attention->document_path, basename($attention->document_path));
    }

    public function destroy(Request $request, Animal $animal): RedirectResponse
    {
        $this->ensureCitizen($request);
        Gate::authorize('delete', $animal);

        DB::transaction(function () use ($animal): void {
            foreach (['foto_path', 'cedula_path', 'residencia_path', 'vacunas_path'] as $column) {
                Storage::disk('local')->delete($animal->{$column});
            }
            foreach ($animal->sterilizations as $sterilization) {
                Storage::disk('local')->delete($sterilization->document_path);
            }
            foreach ($animal->veterinaryAttentions as $attention) {
                if ($attention->document_path) {
                    Storage::disk('local')->delete($attention->document_path);
                }
            }

            $animal->delete();
        });

        return back()->with('status', 'Registro de animal eliminado.');
    }

    public function sheet(Request $request, Animal $animal): View
    {
        $this->ensureCitizen($request);
        Gate::authorize('view', $animal);
        $animal->load(['sterilizations', 'veterinaryAttentions', 'rabiesVaccinations']);

        $disk = Storage::disk('local');
        $documents = [];
        foreach ([
            'cedula' => ['path' => 'cedula_path', 'title' => 'Cédula de identidad del propietario'],
            'residencia' => ['path' => 'residencia_path', 'title' => 'Constancia de residencia'],
            'vacunas' => ['path' => 'vacunas_path', 'title' => 'Constancia de vacunas'],
        ] as $key => $document) {
            $path = $animal->{$document['path']};
            abort_unless($disk->exists($path), 404);
            $documents[] = [
                'url' => route('ciudadano.animales.archivo', [$animal, $key]),
                'title' => $document['title'],
                'mime' => $disk->mimeType($path),
            ];
        }

        foreach ($animal->sterilizations as $sterilization) {
            abort_unless($disk->exists($sterilization->document_path), 404);
            $documents[] = [
                'url' => route('ciudadano.animales.esterilizacion.archivo', [$animal, $sterilization]),
                'title' => 'Comprobante de esterilización · '.$sterilization->sterilized_at->format('d/m/Y'),
                'mime' => $disk->mimeType($sterilization->document_path),
            ];
        }

        return view('citizen.animals.sheet', compact('animal', 'documents'));
    }

    private function ensureCitizen(Request $request): void
    {
        abort_unless($request->user()->role === 'ciudadano', 403, 'Esta sección es exclusiva para ciudadanos.');
    }
}
