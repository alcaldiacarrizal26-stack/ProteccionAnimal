<?php

namespace App\Http\Controllers;

use App\Models\{Animal, AnimalSterilization, AnimalVeterinaryAttention, Campaign, CaseReport, CitizenRequest, PortalNotification, RequestStatus, RequestType, SupportTicket, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class CitizenPortalController extends Controller
{
    private function citizen(Request $r)
    {
        abort_unless($r->user()->role === 'ciudadano', 403, 'Esta sección es exclusiva para ciudadanos.');
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user->roles()->where('nombre', 'ciudadano')->exists(),
            403,
            'Esta sección es exclusiva para ciudadanos.'
        );

        // Mostrar datos reales del ciudadano, limitando el resumen del panel.
        $animals = $user->animals()->latest()->take(4)->get();
        $requests = $user->citizenRequests()
            ->with(['requestType', 'requestStatus'])
            ->latest()
            ->take(5)
            ->get();
        $reports = $user->caseReports()->latest()->take(5)->get();
        $campaigns = Campaign::query()
            ->where('estado', 'publicada')
            ->where(function ($query) {
                $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', today());
            })
            ->orderBy('fecha_inicio')
            ->take(4)
            ->get();
        $unread = $user->portalNotifications()->whereNull('leida_at')->count();

        return view('citizen.dashboard', compact(
            'user', 'animals', 'requests', 'reports', 'campaigns', 'unread'
        ));
    }

    public function animals(Request $r): View
    {
        $this->citizen($r);
        $animals = $r->user()->animals()->latest()->paginate(8);
        return view('citizen.animals.index', compact('animals'));
    }

    public function createAnimal(Request $r): View
    {
        $this->citizen($r);
        ['maxFileBytes' => $maxFileBytes, 'maxTotalBytes' => $maxTotalBytes] = $this->uploadLimits();
        return view('citizen.animals.create', compact('maxFileBytes', 'maxTotalBytes'));
    }

    public function storeAnimal(Request $r): RedirectResponse
    {
        $this->citizen($r);

        $d = $r->validate([
            'nombre'       => 'required|string|max:100',
            'especie'      => ['required', Rule::in(['Canino', 'Felino', 'Ave', 'Conejo', 'Otro'])],
            'raza'         => 'nullable|string|max:100',
            'edad_valor'   => 'required|integer|min:0|max:100',
            'edad_unidad'  => ['required', Rule::in(['meses', 'años'])],
            'sexo'         => ['required', Rule::in(['Macho', 'Hembra', 'No determinado'])],
            'peso_valor'   => 'required|numeric|min:0.01|max:99999.99|decimal:0,2',
            'peso_unidad'  => ['required', Rule::in(['g', 'kg'])],
            'color'        => 'required|string|max:80',
            'esterilizado' => 'required|boolean',
            'patologias'   => 'nullable|string|max:3000',
            'foto'         => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'direccion'    => 'required|string|max:500',
            'cedula'       => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'residencia'   => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'vacunas'      => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $paths = [];
        try {
            foreach (['foto' => 'foto_path', 'cedula' => 'cedula_path', 'residencia' => 'residencia_path', 'vacunas' => 'vacunas_path'] as $key => $col) {
                $paths[$col] = $r->file($key)->store('ciudadanos/' . $r->user()->id . '/animales', 'local');
            }

            // Asignación explícita para no depender de $fillable del modelo.
            $animal = new Animal();
            $animal->user_id        = $r->user()->id;
            $animal->nombre         = $d['nombre'];
            $animal->especie        = $d['especie'];
            $animal->raza           = $d['raza'] ?? null;
            $animal->edad_valor     = (int) $d['edad_valor'];
            $animal->edad_unidad    = $d['edad_unidad'];
            $animal->sexo           = $d['sexo'];
            $animal->peso_valor     = $d['peso_valor'];
            $animal->peso_unidad    = $d['peso_unidad'];
            $animal->color          = $d['color'];
            $animal->esterilizado   = (bool) $d['esterilizado'];
            $animal->patologias     = $d['patologias'] ?? null;
            $animal->direccion      = $d['direccion'];
            $animal->foto_path      = $paths['foto_path'];
            $animal->cedula_path    = $paths['cedula_path'];
            $animal->residencia_path = $paths['residencia_path'];
            $animal->vacunas_path   = $paths['vacunas_path'];
            $animal->numero_planilla = 'PA-' . now()->format('Y') . '-' . Str::upper(Str::random(8));
            $animal->save();
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect()->route('ciudadano.animales')
            ->with('status', 'Animal registrado correctamente. Ya puedes consultar su planilla.');
    }

    public function showAnimal(Request $r, Animal $animal): View
    {
        $this->citizen($r);
        abort_unless($animal->user_id === $r->user()->id, 404);
        $animal->load(['sterilizations', 'veterinaryAttentions', 'rabiesVaccinations']);
        $records = $animal->sterilizations->map(fn ($item) => [
            'type'         => 'Esterilización',
            'date'         => $item->sterilized_at,
            'title'        => 'Procedimiento de esterilización',
            'veterinarian' => null,
            'diagnosis'    => null,
            'treatment'    => null,
            'notes'        => $item->notes,
            'document_url' => route('ciudadano.animales.esterilizacion.archivo', [$animal, $item]),
        ])->concat($animal->veterinaryAttentions->map(fn ($item) => [
            'type'         => 'Atención veterinaria',
            'date'         => $item->attended_at,
            'title'        => $item->reason,
            'veterinarian' => $item->veterinarian,
            'diagnosis'    => $item->diagnosis,
            'treatment'    => $item->treatment,
            'notes'        => $item->notes,
            'document_url' => $item->document_path ? route('ciudadano.animales.atencion-veterinaria.archivo', [$animal, $item]) : null,
        ]))->sortByDesc(fn ($item) => $item['date']->timestamp)->values();

        return view('citizen.animals.show', compact('animal', 'records'));
    }

    public function animalFile(Request $r, Animal $animal, string $file)
    {
        $this->citizen($r);
        abort_unless($animal->user_id === $r->user()->id, 404);
        $columns = ['foto' => 'foto_path', 'cedula' => 'cedula_path', 'residencia' => 'residencia_path', 'vacunas' => 'vacunas_path'];
        abort_unless(isset($columns[$file]), 404);
        $path = $animal->{$columns[$file]};
        abort_unless(Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, basename($path));
    }

    public function animalSterilizationFile(Request $r, Animal $animal, AnimalSterilization $sterilization)
    {
        $this->citizen($r);
        abort_unless($animal->user_id === $r->user()->id && $sterilization->animal_id === $animal->id, 404);
        abort_unless(Storage::disk('local')->exists($sterilization->document_path), 404);
        return Storage::disk('local')->response($sterilization->document_path, basename($sterilization->document_path));
    }

    public function animalVeterinaryAttentionFile(Request $r, Animal $animal, AnimalVeterinaryAttention $attention)
    {
        $this->citizen($r);
        abort_unless($animal->user_id === $r->user()->id && $attention->animal_id === $animal->id, 404);
        abort_unless($attention->document_path && Storage::disk('local')->exists($attention->document_path), 404);
        return Storage::disk('local')->response($attention->document_path, basename($attention->document_path));
    }

    public function destroyAnimal(Request $r, Animal $animal): RedirectResponse
    {
        $this->citizen($r);
        abort_unless($animal->user_id === $r->user()->id, 404);
        DB::transaction(function () use ($animal) {
            foreach (['foto_path', 'cedula_path', 'residencia_path', 'vacunas_path'] as $c) {
                Storage::disk('local')->delete($animal->$c);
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

    public function animalSheet(Request $r, Animal $animal): View
    {
        $this->citizen($r);
        abort_unless($animal->user_id === $r->user()->id, 404);
        $animal->load(['sterilizations', 'veterinaryAttentions', 'rabiesVaccinations']);
        $disk = Storage::disk('local');
        $documents = [];
        foreach ([
            'cedula'     => ['path' => 'cedula_path',     'title' => 'Cédula de identidad del propietario'],
            'residencia' => ['path' => 'residencia_path', 'title' => 'Constancia de residencia'],
            'vacunas'    => ['path' => 'vacunas_path',    'title' => 'Constancia de vacunas'],
        ] as $key => $document) {
            $path = $animal->{$document['path']};
            abort_unless($disk->exists($path), 404);
            $documents[] = [
                'url'   => route('ciudadano.animales.archivo', [$animal, $key]),
                'title' => $document['title'],
                'mime'  => $disk->mimeType($path),
            ];
        }
        foreach ($animal->sterilizations as $sterilization) {
            abort_unless($disk->exists($sterilization->document_path), 404);
            $documents[] = [
                'url'   => route('ciudadano.animales.esterilizacion.archivo', [$animal, $sterilization]),
                'title' => 'Comprobante de esterilización · ' . $sterilization->sterilized_at->format('d/m/Y'),
                'mime'  => $disk->mimeType($sterilization->document_path),
            ];
        }
        return view('citizen.animals.sheet', compact('animal', 'documents'));
    }

    public function requests(Request $r): View
    {
        $this->citizen($r);
        $requests = $r->user()->citizenRequests()->with(['animal', 'requestType', 'requestStatus'])->latest()->paginate(8);
        return view('citizen.requests.index', compact('requests'));
    }

    public function createRequest(Request $r): View
    {
        $this->citizen($r);
        $animals = $r->user()->animals()->orderBy('nombre')->get();
        $types = [
            'exhibiciones_eventos'   => 'Avales o permisos para exhibiciones y eventos',
            'establecimiento_comercial' => 'Permiso para establecimiento comercial de fauna',
            'animales_peligrosos'    => 'Certificado de tenencia de animales potencialmente peligrosos',
            'aval_esterilizacion'    => 'Aval Jornada de Esterilización',
        ];
        ['maxFileBytes' => $maxFileBytes, 'maxTotalBytes' => $maxTotalBytes] = $this->uploadLimits();
        return view('citizen.requests.create', compact('animals', 'types', 'maxFileBytes', 'maxTotalBytes'));
    }

    private function uploadLimits(): array
    {
        $postMax = $this->parseIniSize((string) ini_get('post_max_size'));
        $uploadMax = (int) \Symfony\Component\HttpFoundation\File\UploadedFile::getMaxFilesize();
        $maxFileBytes = (int) floor(min(5 * 1024 * 1024, $uploadMax) * .9);
        $maxTotalBytes = $postMax === PHP_INT_MAX
            ? PHP_INT_MAX
            : (int) floor($postMax * .7);

        return compact('maxFileBytes', 'maxTotalBytes');
    }

    private function parseIniSize(string $size): int
    {
        if (!preg_match('/^\s*(\d+)\s*([KMG]?)\s*$/i', $size, $matches)) {
            return PHP_INT_MAX;
        }
        $bytes = (int) $matches[1];
        $factor = match (strtoupper($matches[2])) {
            'K' => 1024,
            'M' => 1024 ** 2,
            'G' => 1024 ** 3,
            default => 1,
        };

        return $bytes > intdiv(PHP_INT_MAX, $factor) ? PHP_INT_MAX : $bytes * $factor;
    }

    public function storeRequest(Request $r): RedirectResponse
    {
        $this->citizen($r);
        $type = $r->input('tipo');
        $cedulaRule = 'regex:/^[VE]-[0-9]{1,8}$/i';
        $phoneRule = 'regex:/^04[0-9]{9}$/';
        $rules = ['tipo' => ['required', Rule::in(['exhibiciones_eventos', 'establecimiento_comercial', 'animales_peligrosos', 'aval_esterilizacion'])]];

        if ($type === 'aval_esterilizacion') {
            $rules += [
                'motivo'             => 'required|string|max:2000',
                'fecha_jornada'      => 'required|date|after_or_equal:today',
                'horario'            => 'required|string|max:100',
                'animales_estimados' => 'required|integer|min:1|max:10000',
                'cupos_comunitarios' => 'required|integer|min:0|max:10000',
                'telefono'           => ['required', $phoneRule],
                'medico_nombre'      => 'required|string|max:80',
                'medico_apellido'    => 'required|string|max:80',
                'medico_cedula'      => ['required', $cedulaRule],
                'titulo_medico'      => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
                'colegiacion'        => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            ];
        }

        if ($type === 'exhibiciones_eventos') {
            $rules += [
                'nombre_evento'       => 'required|string|max:180',
                'tipo_evento'         => ['required', Rule::in(['feria', 'recreativa', 'deportiva', 'circense', 'exhibicion', 'otro'])],
                'descripcion_evento'  => 'required|string|max:2500',
                'fecha_evento'        => 'required|date|after_or_equal:today',
                'hora_evento'         => 'required|string|max:50',
                'lugar_evento'        => 'required|string|max:300',
                'telefono_responsable'=> ['required', $phoneRule],
                'cantidad_animales'   => 'required|integer|min:1|max:10000',
                'medidas_bienestar'   => 'required|string|max:2500',
                'documento_identidad' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
                'plan_evento'         => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            ];
        }

        if ($type === 'establecimiento_comercial') {
            $rules += [
                'tipo_establecimiento' => ['required', Rule::in(['tienda_mascotas', 'clinica_veterinaria', 'peluqueria_canina', 'centro_cria', 'otro'])],
                'empresa'              => 'required|string|max:180',
                'rif_empresa'          => ['required', 'regex:/^[JGVEP]-[0-9]{9}$/i'],
                'calle'                => 'required|string|max:180',
                'edificio'             => 'nullable|string|max:180',
                'numero_local'         => 'required|string|max:80',
                'parroquia'            => 'required|string|max:100',
                'referencia'           => 'nullable|string|max:300',
                'responsable_nombre'   => 'required|string|max:100',
                'responsable_apellido' => 'required|string|max:100',
                'responsable_cedula'   => ['required', $cedulaRule],
                'telefono_principal'   => ['required', $phoneRule],
                'ocupacion'            => ['required', Rule::in(['propietario', 'arrendatario', 'comodato'])],
                'documento_ocupacion'  => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
                'disposicion_desechos'=> 'required|string|max:2000',
                'limpieza'             => 'required|string|max:2000',
                'control_plagas'       => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
                'medidas_bienestar'    => 'required|string|max:2500',
                'rif_documento'        => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
                'registro_mercantil'   => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            ];
        }

        if ($type === 'animales_peligrosos') {
            $rules += [
                'animal_nombre'       => 'required|string|max:100',
                'especie'             => 'required|string|max:80',
                'raza'                => 'required|string|max:100',
                'sexo'                => ['required', Rule::in(['macho', 'hembra', 'no_especificado'])],
                'edad'                => 'nullable|string|max:50',
                'color'               => 'required|string|max:100',
                'microchip'           => 'nullable|string|max:100',
                'direccion'           => 'required|string|max:300',
                'medidas_seguridad'   => 'required|string|max:2500',
                'motivo_tenencia'     => 'required|string|max:1500',
                'telefono_propietario'=> ['required', $phoneRule],
                'foto_animal'         => 'required|file|mimes:jpg,jpeg,png|max:5120',
                'vacunacion'          => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
                'documento_identidad' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            ];
        }

        $d = $r->validate($rules, [
            'mimes'    => 'El archivo adjunto debe ser de tipo: :values.',
            'uploaded' => 'El servidor no pudo recibir el archivo adjunto. Reduce su tamaño y vuelve a intentarlo.',
            'telefono.regex'            => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
            'telefono_principal.regex'  => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
            'telefono_secundario.regex' => 'El teléfono debe tener 11 dígitos y comenzar por 04.',
            'medico_cedula.regex'       => 'La cédula debe comenzar obligatoriamente por V- o E- y contener hasta 8 dígitos.',
            'regente_cedula.regex'      => 'La cédula debe comenzar obligatoriamente por V- o E- y contener hasta 8 dígitos.',
            'responsable_identificacion.regex' => 'La identificación debe ser una cédula de hasta 10 dígitos o un RIF válido.',
        ]);

        $requestType = RequestType::where('codigo', $type)->firstOrFail();
        $requestStatus = RequestStatus::where('codigo', 'pendiente')->firstOrFail();

        $filePaths = [];
        try {
            foreach ($r->allFiles() as $key => $file) {
                if ($file && $file->isValid()) {
                    $filePaths[$key] = $file->store('ciudadanos/' . $r->user()->id . '/solicitudes', 'local');
                }
            }
            unset($d['_token']);
            foreach (array_keys($filePaths) as $key) {
                unset($d[$key]);
            }
            $request = CitizenRequest::create([
                'user_id'          => $r->user()->id,
                'request_type_id'  => $requestType->id,
                'status_id'        => $requestStatus->id,
                'numero_solicitud' => 'SOL-' . now()->format('Y') . '-' . Str::upper(Str::random(8)),
                'datos'            => $d,
                'documentos'       => $filePaths,
            ]);
            PortalNotification::create([
                'user_id' => $r->user()->id,
                'titulo'  => 'Solicitud recibida',
                'mensaje' => 'Tu solicitud ' . $request->numero_solicitud . ' fue registrada y está pendiente de revisión.',
                'tipo'    => 'solicitud',
                'url'     => route('ciudadano.solicitudes'),
            ]);
        } catch (\Throwable $e) {
            foreach ($filePaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect()->route('ciudadano.solicitudes')->with('status', 'Solicitud enviada correctamente.');
    }

    public function requestSheet(Request $r, CitizenRequest $citizenRequest): View
    {
        $this->citizen($r);
        abort_unless($citizenRequest->user_id === $r->user()->id, 404);
        $citizenRequest->load(['user', 'requestType', 'requestStatus']);
        $disk = Storage::disk('local');
        $documents = [];
        foreach ($citizenRequest->documentos ?? [] as $key => $path) {
            abort_unless($disk->exists($path), 404);
            $documents[] = [
                'key'   => $key,
                'title' => ucfirst(str_replace('_', ' ', $key)),
                'mime'  => $disk->mimeType($path),
                'url'   => route('ciudadano.solicitudes.archivo', [$citizenRequest, $key]),
            ];
        }
        return view('citizen.requests.sheet', compact('citizenRequest', 'documents'));
    }

    public function requestApproval(Request $r, CitizenRequest $citizenRequest): View
    {
        $this->citizen($r);
        abort_unless($citizenRequest->user_id === $r->user()->id && $citizenRequest->estado === 'aprobada', 404);
        return view('documents.request-approval', ['item' => $citizenRequest, 'audience' => 'citizen']);
    }

    public function inspectionAval(Request $r, CitizenRequest $citizenRequest): View
    {
        $this->citizen($r);
        abort_unless(
            $citizenRequest->user_id === $r->user()->id
            && $citizenRequest->estado === 'aprobada'
            && data_get($citizenRequest->datos, 'fecha_inspeccion')
            && data_get($citizenRequest->datos, 'hora_inspeccion'),
            404
        );
        return view('citizen.requests.inspection-aval', compact('citizenRequest'));
    }

    public function requestFile(Request $r, CitizenRequest $citizenRequest, string $key)
    {
        $this->citizen($r);
        abort_unless($citizenRequest->user_id === $r->user()->id, 404);
        $path = $citizenRequest->documentos[$key] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, basename($path));
    }

    public function reports(Request $r): View
    {
        $this->citizen($r);
        $reports = $r->user()->caseReports()->latest()->paginate(8);
        return view('citizen.reports.index', compact('reports'));
    }

    public function storeReport(Request $r): RedirectResponse
    {
        $this->citizen($r);
        $d = $r->validate([
            'tipo'          => ['required', Rule::in(['Maltrato animal', 'Animal abandonado', 'Animal en peligro', 'Animal enfermo o herido', 'Tenencia irresponsable', 'Otro'])],
            'ubicacion'     => 'required|string|max:500',
            'descripcion'   => 'required|string|max:4000',
            'evidencias'    => 'required|array|min:1|max:3',
            'evidencias.*'  => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $paths = [];
        try {
            foreach ($r->file('evidencias', []) as $file) {
                $name = Str::uuid() . '.jpg';
                $relative = 'reportes/' . $r->user()->id . '/' . $name;
                $absolute = Storage::disk('local')->path($relative);
                if (!is_dir(dirname($absolute))) {
                    mkdir(dirname($absolute), 0750, true);
                }
                $this->compressReportImage($file->getRealPath(), $absolute);
                $paths[] = $relative;
            }
            $report = CaseReport::create([
                'user_id'        => $r->user()->id,
                'tipo'           => $d['tipo'],
                'ubicacion'      => $d['ubicacion'],
                'descripcion'    => $d['descripcion'],
                'evidencias'     => $paths,
                'estado'         => 'pendiente',
                'numero_reporte' => 'REP-' . now()->format('Y') . '-' . Str::upper(Str::random(8)),
            ]);
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
        PortalNotification::create([
            'user_id' => $r->user()->id,
            'titulo'  => 'Reporte recibido',
            'mensaje' => 'Tu reporte ' . $report->numero_reporte . ' fue registrado.',
            'tipo'    => 'reporte',
            'url'     => route('ciudadano.reportes'),
        ]);
        return redirect()->route('ciudadano.reportes')->with('status', 'Caso reportado correctamente.');
    }

    private function compressReportImage(string $source, string $destination): void
    {
        if (!function_exists('imagecreatefromstring')) {
            $image = @file_get_contents($source);
            if ($image === false) {
                throw new \RuntimeException('No se pudo leer la imagen.');
            }
            file_put_contents($destination, $image);
            return;
        }
        $data = @file_get_contents($source);
        $image = $data === false ? false : @imagecreatefromstring($data);
        if (!$image) {
            throw new \RuntimeException('No se pudo procesar una imagen adjunta.');
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $max = 1600;
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        $white = imagecolorallocate($out, 255, 255, 255);
        imagefill($out, 0, 0, $white);
        imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagejpeg($out, $destination, 78);
        imagedestroy($image);
        imagedestroy($out);
    }

    public function support(Request $r): View
    {
        $this->citizen($r);
        $tickets = $r->user()->supportTickets()->latest()->paginate(6);
        return view('citizen.support', compact('tickets'));
    }

    public function storeSupport(Request $r): RedirectResponse
    {
        $this->citizen($r);
        $d = $r->validate([
            'asunto'     => 'required|string|max:180',
            'tipo_falla' => ['required', Rule::in(['Acceso al sistema', 'Error al cargar información', 'Problema con un formulario', 'Problema de rendimiento', 'Error en reportes', 'Otro problema'])],
            'descripcion'=> 'required|string|max:4000',
        ]);
        $ticket = SupportTicket::create([
            'user_id' => $r->user()->id,
        ] + $d + [
            'estado'        => 'pendiente',
            'numero_ticket' => 'ST-' . now()->format('Y') . '-' . Str::upper(Str::random(8)),
        ]);
        return back()->with('status', 'Ticket ' . $ticket->numero_ticket . ' creado correctamente.');
    }

    public function campaigns(Request $r): View
    {
        $this->citizen($r);
        $campaigns = Campaign::where('estado', 'publicada')
            ->where(fn ($q) => $q
                ->where(fn ($d) => $d->whereNull('fecha_fin')->whereDate('fecha_inicio', '>=', today()))
                ->orWhereDate('fecha_fin', '>=', today()))
            ->orderBy('fecha_inicio')
            ->paginate(9);
        return view('citizen.campaigns', compact('campaigns'));
    }

    public function notifications(Request $r): View
    {
        $this->citizen($r);
        $user = $r->user();
        $notifications = $user->portalNotifications()->latest()->paginate(12);
        $unreadCount = $user->portalNotifications()->whereNull('leida_at')->count();
        return view('citizen.notifications', compact('notifications', 'unreadCount'));
    }

    public function markAllNotificationsRead(Request $r): RedirectResponse
    {
        $this->citizen($r);
        $r->user()->portalNotifications()->whereNull('leida_at')->update(['leida_at' => now()]);
        return back()->with('status', 'Todas las notificaciones fueron marcadas como leídas.');
    }

    public function profile(Request $r): View
    {
        $this->citizen($r);
        return view('citizen.profile');
    }

    public function updateEmail(Request $r): RedirectResponse
    {
        $this->citizen($r);
        $d = $r->validate([
            'email'            => ['required', 'email', 'max:255', 'lowercase', Rule::unique('users', 'email')->ignore($r->user()->id)],
            'current_password' => 'required|current_password',
        ]);
        $u = $r->user();
        $oldEmail = $u->email;
        $u->email = $d['email'];
        $u->email_verified_at = null;
        $u->save();
        $u->sendEmailVerificationNotification();
        try {
            \Illuminate\Support\Facades\Notification::route('mail', $oldEmail)
                ->notify(new \App\Notifications\EmailChangedNotification($d['email']));
        } catch (\Throwable $e) {
            report($e);
        }
        PortalNotification::create([
            'user_id' => $u->id,
            'titulo'  => 'Correo actualizado',
            'mensaje' => 'Tu correo fue cambiado. Verifica la nueva dirección para volver a usar el panel.',
            'tipo'    => 'seguridad',
        ]);
        return redirect()->route('verification.notice')
            ->with('status', 'Correo actualizado. Confirma el nuevo correo para volver a usar el panel.');
    }

    public function updatePassword(Request $r): RedirectResponse
    {
        $this->citizen($r);
        $d = $r->validate([
            'current_password' => 'required|current_password',
            'password'         => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
        ]);
        $u = $r->user();
        $u->password = $d['password'];
        $u->save();
        PortalNotification::create([
            'user_id' => $u->id,
            'titulo'  => 'Contraseña actualizada',
            'mensaje' => 'La contraseña de tu cuenta se cambió correctamente.',
            'tipo'    => 'seguridad',
        ]);
        try {
            $u->notify(new \App\Notifications\PasswordChangedNotification());
        } catch (\Throwable $e) {
            report($e);
        }
        return back()->with('status', 'Contraseña actualizada correctamente.');
    }

    public function search(Request $r)
    {
        $this->citizen($r);
        $term = trim((string) $r->query('q', ''));
        if (mb_strlen($term) < 2) return response()->json([]);
        $like = '%'.mb_strtolower($term).'%';
        $items = [];
        $routes = [
            ['Mi panel', 'ciudadano.panel'], ['Animales registrados', 'ciudadano.animales'],
            ['Registrar animal', 'ciudadano.animales.create'], ['Solicitudes', 'ciudadano.solicitudes'],
            ['Nueva solicitud', 'ciudadano.solicitudes.create'], ['Reportar un caso', 'ciudadano.reportes'],
            ['Campañas', 'ciudadano.campanas'], ['Soporte técnico', 'ciudadano.soporte'],
            ['Administrar perfil', 'ciudadano.perfil'], ['Notificaciones', 'ciudadano.notificaciones'],
        ];
        foreach ($routes as [$label, $routeName]) if (str_contains(mb_strtolower($label), mb_strtolower($term))) $items[] = ['label' => 'Módulo: '.$label, 'url' => route($routeName)];

        foreach ($r->user()->animals()->where(function ($q) use ($like) {
            foreach (['nombre','especie','raza','color','numero_planilla','patologias'] as $i => $column) {
                $method = $i === 0 ? 'whereRaw' : 'orWhereRaw';
                $q->{$method}("LOWER(COALESCE($column, '')) LIKE ?", [$like]);
            }
        })->latest()->take(5)->get() as $animal) $items[] = ['label' => 'Animal: '.$animal->nombre.' · '.($animal->numero_planilla ?? $animal->especie), 'url' => route('ciudadano.animales.show', $animal)];

        foreach ($r->user()->citizenRequests()->with('requestType')->where(function ($q) use ($like) {
            $q->whereRaw("LOWER(COALESCE(numero_solicitud, '')) LIKE ?", [$like])
                ->orWhereHas('requestType', fn ($t) => $t->whereRaw("LOWER(COALESCE(codigo, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(nombre, '')) LIKE ?", [$like]));
        })->latest()->take(4)->get() as $request) $items[] = ['label' => 'Solicitud: '.$request->numero_solicitud.' · '.($request->requestType?->nombre ?? $request->tipo), 'url' => route('ciudadano.solicitudes')];

        foreach ($r->user()->caseReports()->where(function ($q) use ($like) {
            $q->whereRaw("LOWER(COALESCE(numero_reporte, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(tipo, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(ubicacion, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]);
        })->latest()->take(3)->get() as $report) $items[] = ['label' => 'Reporte: '.$report->numero_reporte.' · '.$report->tipo, 'url' => route('ciudadano.reportes')];

        foreach (Campaign::query()->where('estado', 'publicada')->where(function ($q) use ($like) {
            $q->whereRaw("LOWER(COALESCE(titulo, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(tipo, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(ubicacion, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]);
        })->latest()->take(3)->get() as $campaign) $items[] = ['label' => 'Campaña: '.$campaign->titulo, 'url' => route('ciudadano.campanas')];

        foreach ($r->user()->supportTickets()->where(function ($q) use ($like) {
            $q->whereRaw("LOWER(COALESCE(numero_ticket, '')) LIKE ?", [$like])->orWhereRaw("LOWER(COALESCE(asunto, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE(descripcion, '')) LIKE ?", [$like]);
        })->latest()->take(3)->get() as $ticket) $items[] = ['label' => 'Ticket: '.$ticket->numero_ticket.' · '.$ticket->asunto, 'url' => route('ciudadano.soporte')];
        return response()->json(array_slice($items, 0, 12));
    }
}