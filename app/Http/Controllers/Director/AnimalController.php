<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommunityAnimalRequest;
use App\Models\Animal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    private function ensureDirector(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['director', 'administrador'], true), 403, 'Acceso exclusivo a dirección.');
    }
}
