<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnimalSterilizationRequest;
use App\Http\Requests\StoreCommunityAnimalRequest;
use App\Http\Requests\StoreRabiesVaccinationRequest;
use App\Http\Requests\StoreVeterinaryAttentionRequest;
use App\Models\Animal;
use App\Models\AnimalSterilization;
use App\Models\AnimalVeterinaryAttention;
use App\Models\PortalNotification;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AnimalController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureDirector($request);
        $query = Animal::with('user')->latest();
        if ($request->filled('sexo')) {
            $query->where('sexo', $request->query('sexo'));
        }
        if ($request->filled('esterilizado')) {
            $query->where('esterilizado', $request->query('esterilizado'));
        }
        if ($request->filled('patologias')) {
            $query->whereNotNull('patologias')->where('patologias', '!=', '');
        }

        return view('director.list', [
            'page' => 'censo',
            'title' => 'Censo de animales',
            'items' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function show(Request $request, Animal $animal): View
    {
        $this->ensureDirector($request);
        $animal->load(['user', 'sterilizations', 'veterinaryAttentions', 'rabiesVaccinations']);
        $records = $animal->rabiesVaccinations->map(fn ($item) => [
            'type' => 'Vacunación antirrábica',
            'date' => $item->vaccinated_at,
            'title' => $item->vaccine_name,
            'veterinarian' => null,
            'diagnosis' => null,
            'treatment' => $item->health_entity,
            'notes' => null,
            'document_url' => null,
        ])->concat($animal->sterilizations->map(fn ($item) => [
            'type' => 'Esterilización',
            'date' => $item->sterilized_at,
            'title' => 'Procedimiento de esterilización',
            'veterinarian' => null,
            'diagnosis' => null,
            'treatment' => null,
            'notes' => $item->notes,
            'document_url' => route('director.censo.esterilizaciones.archivo', [$animal, $item]),
        ]))->concat($animal->veterinaryAttentions->map(fn ($item) => [
            'type' => 'Atención veterinaria',
            'date' => $item->attended_at,
            'title' => $item->reason,
            'veterinarian' => $item->veterinarian,
            'diagnosis' => $item->diagnosis,
            'treatment' => $item->treatment,
            'notes' => $item->notes,
            'document_url' => $item->document_path
                ? route('director.censo.atenciones-veterinarias.archivo', [$animal, $item])
                : null,
        ]))->sortByDesc(fn ($item) => $item['date']->timestamp)->values();

        return view('director.animal-detail', compact('animal', 'records'));
    }

    public function sheet(Request $request, Animal $animal): View
    {
        $this->ensureDirector($request);
        $animal->load(['user', 'sterilizations', 'veterinaryAttentions', 'rabiesVaccinations']);

        return view('director.animal-sheet', compact('animal'));
    }

    public function photo(Request $request, Animal $animal)
    {
        $this->ensureDirector($request);
        abort_unless($animal->foto_path && Storage::disk('local')->exists($animal->foto_path), 404);

        return Storage::disk('local')->response($animal->foto_path, basename($animal->foto_path));
    }

    public function sterilizationStore(
        StoreAnimalSterilizationRequest $request,
        Animal $animal,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->ensureDirector($request);
        $data = $request->validated();
        $path = $request->file('comprobante')->store('censo/'.$animal->id.'/esterilizaciones', 'local');
        if ($path === false) {
            throw new \RuntimeException('No se pudo guardar el comprobante de esterilización.');
        }

        try {
            DB::transaction(function () use ($animal, $request, $data, $path): void {
                $animal->sterilizations()->create([
                    'recorded_by' => $request->user()->id,
                    'sterilized_at' => $data['sterilized_at'],
                    'document_path' => $path,
                    'notes' => $data['notes'] ?? null,
                ]);
                if (! $animal->esterilizado) {
                    $animal->forceFill(['esterilizado' => true])->save();
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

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
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->ensureDirector($request);
        $data = $request->validated();
        $path = $request->file('document')?->store('censo/'.$animal->id.'/atenciones-veterinarias', 'local');
        if ($request->hasFile('document') && $path === false) {
            throw new \RuntimeException('No se pudo guardar el adjunto de la atención veterinaria.');
        }

        try {
            $animal->veterinaryAttentions()->create([
                'recorded_by' => $request->user()->id,
                'attended_at' => $data['attended_at'],
                'veterinarian' => $data['veterinarian'],
                'reason' => $data['reason'],
                'diagnosis' => $data['diagnosis'] ?? null,
                'treatment' => $data['treatment'],
                'notes' => $data['notes'] ?? null,
                'document_path' => $path,
            ]);
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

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
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->ensureDirector($request);
        $data = $request->validated();
        $animal->rabiesVaccinations()->create($data + ['registered_by' => $request->user()->id]);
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

    public function create(Request $request): View
    {
        $this->ensureDirector($request);

        return view('director.animal-create');
    }

    public function store(StoreCommunityAnimalRequest $request): RedirectResponse
    {
        $this->ensureDirector($request);
        $data = $request->validated();
        $path = $request->file('foto')?->store('censo-comunitario', 'local');
        if ($request->hasFile('foto') && $path === false) {
            throw new \RuntimeException('No se pudo guardar la fotografía del animal comunitario.');
        }

        try {
            $owner = User::firstOrCreate(
                ['email' => 'censo-comunitario@proteccion-animal.invalid'],
                [
                    'nombre' => 'Registro',
                    'apellido' => 'Comunitario',
                    'cedula' => 'COM'.Str::upper(Str::random(7)),
                    'password' => Str::random(40),
                ],
            );
            if (! $owner->roles()->exists()) {
                $owner->assignRole('ciudadano');
            }

            Animal::create([
                'user_id' => $owner->id,
                'cuidador_nombre' => $data['cuidador_nombre'],
                'cuidador_apellido' => $data['cuidador_apellido'],
                'cuidador_cedula' => $data['cuidador_cedula'],
                'cuidador_telefono' => $data['cuidador_telefono'],
                'nombre' => ($data['nombre'] ?? null) ?: 'Animal comunitario',
                'especie' => $data['especie'],
                'raza' => null,
                'edad_valor' => $data['edad_valor'] ?? 0,
                'edad_unidad' => $data['edad_unidad'] ?? 'años',
                'sexo' => $data['sexo'],
                'peso_valor' => $data['peso_valor'] ?? 0,
                'peso_unidad' => $data['peso_unidad'] ?? 'kg',
                'color' => $data['color'] ?? 'No indicado',
                'esterilizado' => $data['esterilizado'],
                'patologias' => $data['patologias'] ?? null,
                'foto_path' => $path ?? '',
                'direccion' => $data['direccion'],
                'cedula_path' => '',
                'residencia_path' => '',
                'vacunas_path' => '',
                'numero_planilla' => 'COM-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
            ]);
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('director.censo')->with(
            'status',
            'Animal comunitario registrado. Cuidador: '.$data['cuidador_nombre'].' '.$data['cuidador_apellido'].' · '.$data['cuidador_telefono'],
        );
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
