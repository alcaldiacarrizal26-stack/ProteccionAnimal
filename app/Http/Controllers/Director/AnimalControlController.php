<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnimalSterilizationRequest;
use App\Http\Requests\StoreRabiesVaccinationRequest;
use App\Http\Requests\StoreVeterinaryAttentionRequest;
use App\Models\Animal;
use App\Models\AnimalSterilization;
use App\Models\AnimalVeterinaryAttention;
use App\Models\PortalNotification;
use App\Services\AdminAuditLogger;
use App\Services\AnimalHealthRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AnimalControlController extends Controller
{
    public function controlForm(Request $request, string $kind, Animal $animal): View
    {
        $this->ensureDirector($request);
        abort_unless(in_array($kind, ['rabia', 'esterilizaciones', 'veterinaria'], true), 404);
        $animal->load('user');

        return view('director.animal-control-form', compact('animal', 'kind'));
    }

    public function rabiesControl(Request $request): View
    {
        return $this->controlSearch($request, 'rabia');
    }

    public function sterilizationControl(Request $request): View
    {
        return $this->controlSearch($request, 'esterilizaciones');
    }

    public function veterinaryControl(Request $request): View
    {
        return $this->controlSearch($request, 'veterinaria');
    }

    public function rabiesStore(
        StoreRabiesVaccinationRequest $request,
        Animal $animal,
        AnimalHealthRecordService $records,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->ensureDirector($request);
        $records->recordRabiesVaccination($animal, $request->user(), $request->validated());
        $auditLogger->record($request, 'registro_vacuna_antirrabica', 'Animal #'.$animal->id);

        $animal->loadMissing('user');
        if ($animal->user_id && $animal->user?->role === 'ciudadano') {
            PortalNotification::create([
                'user_id' => $animal->user_id,
                'tipo' => 'vacuna_antirrabica',
                'titulo' => 'Vacunación antirrábica registrada',
                'mensaje' => 'Se actualizó el registro de vacunación antirrábica de tu animal: '.$animal->nombre,
            ]);
        }

        return redirect()->route('director.censo.detalle', $animal)->with('status', 'Vacunación antirrábica guardada.');
    }

    public function sterilizationStore(
        StoreAnimalSterilizationRequest $request,
        Animal $animal,
        AnimalHealthRecordService $records,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->ensureDirector($request);
        $records->recordSterilization($animal, $request->user(), $request->validated(), $request->file('comprobante'));
        $auditLogger->record($request, 'registro_esterilizacion', 'Animal #'.$animal->id);

        return back()->with('status', 'Comprobante de esterilización guardado y estado del animal actualizado.');
    }

    public function sterilizationFile(Request $request, Animal $animal, AnimalSterilization $sterilization)
    {
        $this->ensureDirector($request);
        abort_unless($sterilization->animal_id === $animal->id, 404);
        abort_unless(Storage::disk('local')->exists($sterilization->document_path), 404);

        return Storage::disk('local')->response($sterilization->document_path, basename($sterilization->document_path));
    }

    public function veterinaryAttentionStore(
        StoreVeterinaryAttentionRequest $request,
        Animal $animal,
        AnimalHealthRecordService $records,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->ensureDirector($request);
        $records->recordVeterinaryAttention($animal, $request->user(), $request->validated(), $request->file('document'));
        $auditLogger->record($request, 'registro_atencion_veterinaria', 'Animal #'.$animal->id);

        return back()->with('status', 'Atención veterinaria registrada correctamente.');
    }

    public function veterinaryAttentionFile(Request $request, Animal $animal, AnimalVeterinaryAttention $attention)
    {
        $this->ensureDirector($request);
        abort_unless($attention->animal_id === $animal->id, 404);
        abort_unless($attention->document_path && Storage::disk('local')->exists($attention->document_path), 404);

        return Storage::disk('local')->response($attention->document_path, basename($attention->document_path));
    }

    private function controlSearch(Request $request, string $kind): View
    {
        $this->ensureDirector($request);
        $animals = collect();
        $term = trim((string) $request->query('cedula', ''));
        $digits = preg_replace('/\D/', '', $term);

        if (mb_strlen($digits) >= 2) {
            $animals = Animal::with('user')
                ->where(function ($query) use ($digits): void {
                    $query->whereRaw("regexp_replace(coalesce(cuidador_cedula,''), '[^0-9]', '', 'g') LIKE ?", ['%'.$digits.'%'])
                        ->orWhereHas('user', fn ($user) => $user
                            ->whereRaw("regexp_replace(coalesce(cedula,''), '[^0-9]', '', 'g') LIKE ?", ['%'.$digits.'%']));
                })
                ->limit(30)
                ->get();
        }

        return view('director.animal-control-search', compact('kind', 'animals', 'term'));
    }

    private function ensureDirector(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['director', 'administrador'], true), 403, 'Acceso exclusivo a dirección.');
    }
}
