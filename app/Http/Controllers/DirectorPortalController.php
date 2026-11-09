<?php
namespace App\Http\Controllers;

use App\Models\{Animal,AnimalSterilization,AnimalVeterinaryAttention,AnimalRabiesVaccination,Campaign,CaseReport,CitizenRequest,PortalNotification,SupportTicket,User};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DirectorPortalController extends Controller
{
    private function guard(Request $r): void { abort_unless(in_array($r->user()->role,['director','administrador'],true),403,'Acceso exclusivo a dirección.'); }
    private function writeAudit(string $action, string $detail = ''): void
    {
        if (Schema::hasTable('admin_audits')) {
            DB::table('admin_audits')->insert([
                'user_id' => auth()->id(), 'action' => $action, 'detail' => $detail,
                'ip' => request()->ip(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
    private function campaignIsActive(Campaign $campaign): bool { $limit = $campaign->fecha_fin ?: $campaign->fecha_inicio; return !$limit || $limit->isToday() || $limit->isFuture(); }
    public function dashboard(Request $r){$this->guard($r);return view('director.dashboard',['counts'=>['solicitudes'=>CitizenRequest::count(),'pendientes'=>CitizenRequest::whereHas('requestStatus', fn($q) => $q->where('codigo', 'pendiente'))->count(),'reportes'=>CaseReport::count(),'animales'=>Animal::count(),'campanas'=>Campaign::count()],'requests'=>CitizenRequest::with(['user','requestType','requestStatus'])->latest()->take(6)->get(),'reports'=>CaseReport::with('user')->latest()->take(5)->get(),'animals'=>Animal::latest()->take(5)->get(),'unread'=>PortalNotification::where('user_id',$r->user()->id)->whereNull('leida_at')->count()]);}
    public function search(Request $r)
    {
        $this->guard($r);
        $term = trim((string) $r->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $like = '%'.mb_strtolower($term).'%';
        $results = [];

        foreach (CitizenRequest::query()->with('requestType')->where(function ($query) use ($like) {
            $query->whereRaw('LOWER(numero_solicitud) LIKE ?', [$like])
                ->orWhereHas('requestType', fn ($type) => $type
                    ->whereRaw('LOWER(codigo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nombre) LIKE ?', [$like]));
        })->latest()->take(3)->get() as $item) {
            $results[] = [
                'label' => 'Solicitud: '.$item->numero_solicitud.' · '.($item->requestType?->nombre ?? $item->tipo),
                'url' => route('director.solicitudes.detalle', $item),
            ];
        }

        foreach (CaseReport::query()->where(function ($query) use ($like) {
            $query->whereRaw('LOWER(numero_reporte) LIKE ?', [$like])
                ->orWhereRaw('LOWER(tipo) LIKE ?', [$like])
                ->orWhereRaw('LOWER(ubicacion) LIKE ?', [$like]);
        })->latest()->take(3)->get() as $item) {
            $results[] = [
                'label' => 'Reporte: '.$item->numero_reporte.' · '.$item->tipo,
                'url' => route('director.reportes.detalle', $item),
            ];
        }

        foreach (Animal::query()->where(function ($query) use ($like) {
            $query->whereRaw('LOWER(nombre) LIKE ?', [$like])
                ->orWhereRaw('LOWER(numero_planilla) LIKE ?', [$like]);
        })->latest()->take(3)->get() as $animal) {
            $results[] = [
                'label' => 'Animal: '.$animal->nombre.' · '.$animal->numero_planilla,
                'url' => route('director.censo.detalle', $animal),
            ];
        }

        foreach (Campaign::query()->where(function ($query) use ($like) {
            $query->whereRaw('LOWER(titulo) LIKE ?', [$like])
                ->orWhereRaw('LOWER(tipo) LIKE ?', [$like]);
        })->latest()->take(3)->get() as $campaign) {
            $results[] = [
                'label' => 'Campaña: '.$campaign->titulo,
                'url' => route('director.campanas'),
            ];
        }

        foreach (SupportTicket::query()->where(function ($query) use ($like) {
            $query->whereRaw('LOWER(numero_ticket) LIKE ?', [$like])
                ->orWhereRaw('LOWER(asunto) LIKE ?', [$like]);
        })->latest()->take(3)->get() as $ticket) {
            $results[] = [
                'label' => 'Ticket: '.$ticket->numero_ticket.' · '.$ticket->asunto,
                'url' => route('director.soporte'),
            ];
        }

        return response()->json(array_slice($results, 0, 10));
    }
    public function requests(Request $r){$this->guard($r);$q=CitizenRequest::with(['user','animal','requestType','requestStatus'])->latest();if($r->filled('estado'))$q->whereHas('requestStatus',fn($status)=>$status->where('codigo',$r->query('estado')));if($r->filled('tipo') && ctype_digit((string)$r->query('tipo')))$q->where('request_type_id',(int)$r->query('tipo'));return view('director.list',['page'=>'solicitudes','title'=>'Solicitudes','items'=>$q->paginate(12)->withQueryString()]);}
    public function requestShow(Request $r,CitizenRequest $item){$this->guard($r);$item->load(['user','animal']);return view('director.detail',['kind'=>'solicitud','item'=>$item]);}
    public function requestApproval(Request $r,CitizenRequest $item){$this->guard($r);abort_unless($item->estado==='aprobada' && $item->tipo!=='inspeccion_local',404);$item->load('user');return view('documents.request-approval',['item'=>$item,'audience'=>'director']);}
    public function inspectionAval(Request $r,CitizenRequest $item){$this->guard($r);abort_unless($item->estado==='aprobada' && data_get($item->datos,'fecha_inspeccion') && data_get($item->datos,'hora_inspeccion'),404);$item->load('user');return view('citizen.requests.inspection-aval',['citizenRequest'=>$item]);}
    public function requestFile(Request $r, CitizenRequest $item, string $key)
    {
        $this->guard($r);
        $documents = $item->documentos ?? [];
        abort_unless(is_array($documents) && array_key_exists($key, $documents), 404);
        $path = $documents[$key];
        abort_unless(is_string($path) && $path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path));
    }

    public function requestSchedule(Request $r, CitizenRequest $item)
    {
        $this->guard($r);
        abort_unless($item->estado === 'aprobada', 403, 'Solo puedes agendar solicitudes aprobadas.');
        $action = $r->validate(['action' => ['required', Rule::in(['inspeccion', 'inspeccion_realizada', 'cita'])]])['action'];
        $datos = $item->datos ?? [];
        if ($action === 'inspeccion') {
            abort_unless($item->tipo === 'establecimiento_comercial', 403);
            $data = $r->validate(['fecha_inspeccion' => ['required','date','after_or_equal:today'], 'hora_inspeccion' => ['required','date_format:H:i']]);
            $datos['fecha_inspeccion'] = $data['fecha_inspeccion'];
            $datos['hora_inspeccion'] = $data['hora_inspeccion'];
            $datos['inspeccion_realizada'] = false;
            $message = 'Se agendó la inspección del establecimiento.';
            $title = 'Inspección de establecimiento agendada';
            $notification = 'La inspección de tu establecimiento para la solicitud '.$item->numero_solicitud.' está programada para el '.Carbon::parse($data['fecha_inspeccion'])->format('d/m/Y').' a las '.$data['hora_inspeccion'].'.';
        } elseif ($action === 'inspeccion_realizada') {
            abort_unless($item->tipo === 'establecimiento_comercial' && data_get($datos,'fecha_inspeccion') && data_get($datos,'hora_inspeccion'), 422);
            $datos['inspeccion_realizada'] = true;
            $message = 'La inspección quedó marcada como realizada. Ya puedes programar la cita del ciudadano.';
            $title = 'Inspección realizada';
            $notification = 'La inspección de tu establecimiento para la solicitud '.$item->numero_solicitud.' fue marcada como realizada. La Dirección coordinará la cita correspondiente.';
        } else {
            if ($item->tipo === 'establecimiento_comercial') abort_unless(data_get($datos,'inspeccion_realizada') === true, 422, 'Primero debes marcar la inspección como realizada.');
            $data = $r->validate(['fecha_cita' => ['required','date','after_or_equal:today'], 'hora_cita' => ['required','date_format:H:i']]);
            $datos['fecha_cita'] = $data['fecha_cita'];
            $datos['hora_cita'] = $data['hora_cita'];
            $message = 'La cita del ciudadano quedó agendada.';
            $title = 'Cita de atención agendada';
            $notification = 'Tienes una cita relacionada con la solicitud '.$item->numero_solicitud.' el '.Carbon::parse($data['fecha_cita'])->format('d/m/Y').' a las '.$data['hora_cita'].'.';
        }
        $item->datos = $datos;
        $item->save();
        PortalNotification::create(['user_id'=>$item->user_id,'titulo'=>$title,'mensaje'=>$notification,'tipo'=>'solicitud','url'=>route('ciudadano.solicitudes')]);
        if ($action === 'cita' && $item->user) {
            try {
                $item->user->notify(new \App\Notifications\BrandedEmailNotification(
                    'Cita asignada para tu solicitud - Protección Animal Carrizal',
                    'Tu cita ha sido asignada',
                    'Hola '.($item->user->nombre ?? ''),
                    ['La Dirección de Protección Animal asignó una fecha y hora para atender tu solicitud.'],
                    ['Número de solicitud' => $item->numero_solicitud, 'Fecha de la cita' => Carbon::parse($datos['fecha_cita'])->format('d/m/Y'), 'Hora de la cita' => $datos['hora_cita'], 'Tipo de solicitud' => (string) $item->tipo],
                    'Consultar mis solicitudes',
                    route('ciudadano.solicitudes')
                ));
            } catch (\Throwable $e) { report($e); }
        }
        return redirect()->route('director.solicitudes.detalle',$item)->with('status',$message);
    }

    public function requestUpdate(Request $r, CitizenRequest $item)
    {
        $this->guard($r);
        $d = $r->validate([
            'estado' => ['required', Rule::in(['aprobada', 'rechazada', 'pendiente'])],
            'motivo_rechazo' => ['required_if:estado,rechazada', 'nullable', 'string', 'max:2000'],
        ]);
        $previousStatus = $item->estado;
        $item->motivo_rechazo = $d['estado'] === 'rechazada' ? ($d['motivo_rechazo'] ?? '') : null;
        $item->estado = $d['estado'];
        $item->aprobado_at = $d['estado'] === 'aprobada' ? now() : null;
        $item->save();
        $this->writeAudit('decision_solicitud', 'Solicitud '.$item->numero_solicitud.': '.$previousStatus.' -> '.$d['estado']);

        if ($previousStatus !== $d['estado'] && in_array($d['estado'], ['aprobada', 'rechazada'], true) && $item->user) {
            $approved = $d['estado'] === 'aprobada';
            $details = ['Número de solicitud' => $item->numero_solicitud, 'Tipo de solicitud' => (string) $item->tipo];
            if ($approved) {
                $datos = $item->datos ?? [];
                if (!empty($datos['fecha_cita']) && !empty($datos['hora_cita'])) {
                    $details['Fecha de la cita'] = Carbon::parse($datos['fecha_cita'])->format('d/m/Y');
                    $details['Hora de la cita'] = $datos['hora_cita'];
                } else {
                    $details['Cita'] = 'La fecha y hora se comunicarán por correo cuando sean asignadas.';
                }
            } else {
                $details['Motivo del rechazo'] = $item->motivo_rechazo ?: 'No se especificó un motivo.';
            }
            try {
                $item->user->notify(new \App\Notifications\BrandedEmailNotification(
                    $approved ? 'Solicitud aprobada - Protección Animal Carrizal' : 'Solicitud rechazada - Protección Animal Carrizal',
                    $approved ? 'Tu solicitud fue aprobada' : 'Tu solicitud fue rechazada',
                    'Hola '.($item->user->nombre ?? ''),
                    [$approved ? 'La Dirección de Protección Animal aprobó tu solicitud.' : 'La Dirección de Protección Animal revisó tu solicitud y no pudo aprobarla.'],
                    $details,
                    'Consultar mis solicitudes',
                    route('ciudadano.solicitudes')
                ));
            } catch (\Throwable $e) { report($e); }
        }

        return redirect()->route('director.solicitudes.detalle', $item)->with('status', 'Estado de la solicitud actualizado.');
    }
    public function reports(Request $r){$this->guard($r);$q=CaseReport::with('user')->latest();if($r->filled('estado'))$q->where('estado',$r->query('estado'));if($r->filled('tipo'))$q->where('tipo',$r->query('tipo'));return view('director.list',['page'=>'reportes','title'=>'Reportes ciudadanos','items'=>$q->paginate(12)->withQueryString()]);}
    public function reportEvidence(Request $r, CaseReport $item, int $index)
    {
        $this->guard($r);
        $paths = $item->evidencias ?? [];
        abort_unless(is_array($paths) && array_key_exists($index, $paths), 404);
        $path = $paths[$index];
        abort_unless(is_string($path) && preg_match('#^reportes/[0-9]+/[A-Za-z0-9-]+\.jpg$#', $path), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, basename($path), [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function reportShow(Request $r,CaseReport $item){$this->guard($r);$item->load('user');return view('director.detail',['kind'=>'reporte','item'=>$item]);}
    public function reportUpdate(Request $r, CaseReport $item)
    {
        $this->guard($r);
        $d = $r->validate([
            'estado' => ['required', Rule::in(['resuelto', 'rechazada', 'pendiente'])],
            'motivo_rechazo' => ['required_if:estado,rechazada', 'nullable', 'string', 'max:2000'],
        ]);
        $previousStatus = $item->estado;
        $item->estado = $d['estado'];
        $item->motivo_rechazo = $d['estado'] === 'rechazada' ? ($d['motivo_rechazo'] ?? '') : null;
        $item->save();
        $this->writeAudit('decision_reporte', 'Reporte '.$item->numero_reporte.': '.$previousStatus.' -> '.$d['estado']);

        if ($previousStatus !== $d['estado'] && in_array($d['estado'], ['resuelto', 'rechazada'], true) && $item->user) {
            $resolved = $d['estado'] === 'resuelto';
            $details = ['Número de reporte' => $item->numero_reporte, 'Tipo de reporte' => (string) $item->tipo];
            if (!$resolved) {
                $details['Motivo del rechazo'] = $item->motivo_rechazo ?: 'No se especificó un motivo.';
            }
            try {
                $item->user->notify(new \App\Notifications\BrandedEmailNotification(
                    $resolved ? 'Reporte resuelto - Protección Animal Carrizal' : 'Reporte rechazado - Protección Animal Carrizal',
                    $resolved ? 'Tu reporte fue resuelto' : 'Tu reporte fue rechazado',
                    'Hola '.($item->user->nombre ?? ''),
                    [$resolved ? 'La Dirección de Protección Animal actualizó tu reporte y lo marcó como resuelto.' : 'La Dirección de Protección Animal revisó tu reporte y no pudo aceptarlo.'],
                    $details,
                    'Consultar mis reportes',
                    route('ciudadano.reportes')
                ));
            } catch (\Throwable $e) { report($e); }
        }

        return redirect()->route('director.reportes.detalle', $item)->with('status', 'Estado del reporte actualizado.');
    }
    public function animals(Request $r){$this->guard($r);$q=Animal::with('user')->latest();if($r->filled('sexo'))$q->where('sexo',$r->query('sexo'));if($r->filled('esterilizado'))$q->where('esterilizado',$r->query('esterilizado'));if($r->filled('patologias'))$q->whereNotNull('patologias')->where('patologias','!=','');return view('director.list',['page'=>'censo','title'=>'Censo de animales','items'=>$q->paginate(12)->withQueryString()]);}
    public function animalShow(Request $r, Animal $animal)
    {
        $this->guard($r);
        $animal->load(['user', 'sterilizations', 'veterinaryAttentions', 'rabiesVaccinations']);
        $records = $animal->rabiesVaccinations->map(fn ($item) => ['type'=>'Vacunación antirrábica','date'=>$item->vaccinated_at,'title'=>$item->vaccine_name,'veterinarian'=>null,'diagnosis'=>null,'treatment'=>$item->health_entity,'notes'=>null,'document_url'=>null])->concat($animal->sterilizations->map(fn ($item) => [
            'type' => 'Esterilización',
            'date' => $item->sterilized_at,
            'title' => 'Procedimiento de esterilización',
            'veterinarian' => null,
            'diagnosis' => null,
            'treatment' => null,
            'notes' => $item->notes,
            'document_url' => route('director.censo.esterilizaciones.archivo', [$animal, $item]),
        ])->concat($animal->veterinaryAttentions->map(fn ($item) => [
            'type' => 'Atención veterinaria',
            'date' => $item->attended_at,
            'title' => $item->reason,
            'veterinarian' => $item->veterinarian,
            'diagnosis' => $item->diagnosis,
            'treatment' => $item->treatment,
            'notes' => $item->notes,
            'document_url' => $item->document_path ? route('director.censo.atenciones-veterinarias.archivo', [$animal, $item]) : null,
        ])))->sortByDesc(fn ($item) => $item['date']->timestamp)->values();

        return view('director.animal-detail', compact('animal', 'records'));
    }
    public function animalSheet(Request $r, Animal $animal)
    {
        $this->guard($r);
        $animal->load(['user', 'sterilizations', 'veterinaryAttentions', 'rabiesVaccinations']);

        return view('director.animal-sheet', compact('animal'));
    }
    public function animalPhoto(Request $r, Animal $animal){$this->guard($r);abort_unless($animal->foto_path && Storage::disk('local')->exists($animal->foto_path),404);return Storage::disk('local')->response($animal->foto_path,basename($animal->foto_path));}
    public function animalSterilizationStore(Request $r, Animal $animal)
    {
        $this->guard($r);
        $data = $r->validate([
            'sterilized_at' => ['required', 'date', 'before_or_equal:today'],
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'sterilized_at.required' => 'Indica la fecha de esterilización.',
            'sterilized_at.before_or_equal' => 'La fecha de esterilización no puede ser futura.',
            'comprobante.required' => 'Adjunta el comprobante de esterilización.',
            'comprobante.mimes' => 'El comprobante debe ser JPG, JPEG, PNG o PDF.',
            'comprobante.max' => 'El comprobante no puede superar los 5 MB.',
        ]);

        $path = $r->file('comprobante')->store('censo/'.$animal->id.'/esterilizaciones', 'local');
        if ($path === false) {
            throw new \RuntimeException('No se pudo guardar el comprobante de esterilización.');
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($animal, $r, $data, $path) {
                $animal->sterilizations()->create([
                    'recorded_by' => $r->user()->id,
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

        $this->writeAudit('registro_esterilizacion', 'Animal #'.$animal->id);

        return back()->with('status', 'Comprobante de esterilización guardado y estado del animal actualizado.');
    }
    public function animalSterilizationFile(Request $r, Animal $animal, AnimalSterilization $sterilization)
    {
        $this->guard($r);
        abort_unless($sterilization->animal_id === $animal->id, 404);
        abort_unless(Storage::disk('local')->exists($sterilization->document_path), 404);

        return Storage::disk('local')->response($sterilization->document_path, basename($sterilization->document_path));
    }
    public function animalVeterinaryAttentionStore(Request $r, Animal $animal)
    {
        $this->guard($r);
        $data = $r->validate([
            'attended_at' => ['required', 'date', 'before_or_equal:today'],
            'veterinarian' => ['required', 'string', 'max:180'],
            'reason' => ['required', 'string', 'max:180'],
            'diagnosis' => ['nullable', 'string', 'max:3000'],
            'treatment' => ['required', 'string', 'max:4000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'attended_at.before_or_equal' => 'La fecha de atención no puede ser futura.',
            'document.mimes' => 'El adjunto debe ser JPG, PNG o PDF.',
            'document.max' => 'El adjunto no puede superar los 5 MB.',
        ]);

        $path = $r->file('document')?->store('censo/'.$animal->id.'/atenciones-veterinarias', 'local');
        if ($r->hasFile('document') && $path === false) {
            throw new \RuntimeException('No se pudo guardar el adjunto de la atención veterinaria.');
        }

        try {
            $animal->veterinaryAttentions()->create([
                'recorded_by' => $r->user()->id,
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

        $this->writeAudit('registro_atencion_veterinaria', 'Animal #'.$animal->id);

        return back()->with('status', 'Atención veterinaria registrada correctamente.');
    }
    public function animalVeterinaryAttentionFile(Request $r, Animal $animal, AnimalVeterinaryAttention $attention)
    {
        $this->guard($r);
        abort_unless($attention->animal_id === $animal->id, 404);
        abort_unless($attention->document_path && Storage::disk('local')->exists($attention->document_path), 404);

        return Storage::disk('local')->response($attention->document_path, basename($attention->document_path));
    }
    public function animalControlForm(Request $r, string $kind, Animal $animal) { $this->guard($r); abort_unless(in_array($kind,['rabia','esterilizaciones','veterinaria'],true),404); $animal->load('user'); return view('director.animal-control-form',compact('animal','kind')); }
    public function rabiesControl(Request $r) { $this->guard($r); $animals = collect(); $term = trim((string)$r->query('cedula','')); if (mb_strlen(preg_replace('/\D/','',$term)) >= 2) { $digits = preg_replace('/\D/','',$term); $animals = Animal::with('user')->where(function($q) use($digits,$term){ $q->whereRaw("regexp_replace(coalesce(cuidador_cedula,''), '[^0-9]', '', 'g') LIKE ?", ['%'.$digits.'%'])->orWhereHas('user',fn($u)=>$u->whereRaw("regexp_replace(coalesce(cedula,''), '[^0-9]', '', 'g') LIKE ?", ['%'.$digits.'%'])); })->limit(30)->get(); } return view('director.animal-control-search',['kind'=>'rabia','animals'=>$animals,'term'=>$term]); }
    public function sterilizationControl(Request $r) { $this->guard($r); $animals = collect(); $term = trim((string)$r->query('cedula','')); if (mb_strlen(preg_replace('/\D/','',$term)) >= 2) { $digits=preg_replace('/\D/','',$term); $animals=Animal::with('user')->whereRaw("regexp_replace(coalesce(cuidador_cedula,''), '[^0-9]', '', 'g') LIKE ?", ['%'.$digits.'%'])->orWhereHas('user',fn($u)=>$u->whereRaw("regexp_replace(coalesce(cedula,''), '[^0-9]', '', 'g') LIKE ?", ['%'.$digits.'%']))->limit(30)->get(); } return view('director.animal-control-search',['kind'=>'esterilizaciones','animals'=>$animals,'term'=>$term]); }
    public function veterinaryControl(Request $r) { $this->guard($r); $animals = collect(); $term = trim((string)$r->query('cedula','')); if (mb_strlen(preg_replace('/\D/','',$term)) >= 2) { $digits=preg_replace('/\D/','',$term); $animals=Animal::with('user')->whereRaw("regexp_replace(coalesce(cuidador_cedula,''), '[^0-9]', '', 'g') LIKE ?", ['%'.$digits.'%'])->orWhereHas('user',fn($u)=>$u->whereRaw("regexp_replace(coalesce(cedula,''), '[^0-9]', '', 'g') LIKE ?", ['%'.$digits.'%']))->limit(30)->get(); } return view('director.animal-control-search',['kind'=>'veterinaria','animals'=>$animals,'term'=>$term]); }
    public function rabiesStore(Request $r, Animal $animal) { $this->guard($r); $data=$r->validate(['vaccinated_at'=>'required|date|before_or_equal:today','vaccine_name'=>'required|string|max:180','health_entity'=>'required|string|max:220']); $animal->rabiesVaccinations()->create($data+['registered_by'=>$r->user()->id]); $this->writeAudit('registro_vacuna_antirrabica','Animal #'.$animal->id); if($animal->user_id && $animal->user->role==='ciudadano'){ PortalNotification::create(['user_id'=>$animal->user_id,'tipo'=>'vacuna_antirrabica','titulo'=>'Vacunación antirrábica registrada','mensaje'=>'Se actualizó el registro de vacunación antirrábica de tu animal: '.$animal->nombre]); } return redirect()->route('director.censo.detalle',$animal)->with('status','Vacunación antirrábica guardada.'); }
    public function createAnimal(Request $r){$this->guard($r);return view('director.animal-create');}
    public function storeAnimal(Request $r)
    {
        $this->guard($r);
        $data = $r->validate([
            'nombre' => ['nullable', 'string', 'max:100'],
            'especie' => ['required', Rule::in(['Canino', 'Felino', 'Ave', 'Conejo', 'Otro'])],
            'sexo' => ['required', Rule::in(['Macho', 'Hembra', 'No determinado'])],
            'edad_valor' => ['nullable', 'integer', 'min:0', 'max:100'],
            'edad_unidad' => ['nullable', Rule::in(['meses', 'años'])],
            'peso_valor' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'peso_unidad' => ['nullable', Rule::in(['g', 'kg'])],
            'color' => ['nullable', 'string', 'max:80'],
            'esterilizado' => ['required', 'boolean'],
            'patologias' => ['nullable', 'string', 'max:3000'],
            'direccion' => ['required', 'string', 'max:500'],
            'cuidador_nombre' => ['required', 'string', 'max:100'],
            'cuidador_apellido' => ['required', 'string', 'max:100'],
            'cuidador_cedula' => ['required', 'regex:/^[VE]-[0-9]{1,8}$/i'],
            'cuidador_telefono' => ['required', 'regex:/^04[0-9]{9}$/'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], ['edad_valor.integer' => 'La edad debe ser un número entero.']);

        $path = $r->file('foto')?->store('censo-comunitario', 'local');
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

        $animal = Animal::create([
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

        return redirect()->route('director.censo')->with(
            'status',
            'Animal comunitario registrado. Cuidador: '.$data['cuidador_nombre'].' '.$data['cuidador_apellido'].' · '.$data['cuidador_telefono'],
        );
    }
    public function campaigns(Request $r){$this->guard($r);$items=Campaign::latest()->paginate(12);return view('director.list',['page'=>'campanas','title'=>'Campañas','items'=>$items]);}
    public function campaignCreate(Request $r){$this->guard($r);return view('director.campaign-form');}
    public function campaignEdit(Request $r, Campaign $campaign)
    {
        $this->guard($r);
        abort_unless($this->campaignIsActive($campaign), 403, 'La campaña ya finalizó y no puede editarse.');
        $description = Str::before($campaign->descripcion, '\\nAnimales estimados:');
        if ($description === $campaign->descripcion) {
            $description = Str::before($campaign->descripcion, "\nAnimales estimados:");
        }
        $campaign->setAttribute('descripcion', $description);

        return view('director.campaign-form', compact('campaign'));
    }
    public function campaignStore(Request $r)
    {
        $this->guard($r);
        $data = $r->validate([
            'tipo' => ['required', 'string', 'max:30'],
            'fecha' => ['required', 'date'],
            'hora' => ['required', 'date_format:H:i'],
            'lugar' => ['required', 'string', 'max:255'],
            'animales_estimados' => ['required', 'integer', 'min:0', 'max:100000'],
            'cupos_comunitarios' => ['required', 'integer', 'min:0', 'max:100000'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'flyer' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $path = $r->file('flyer')->store('campanas', 'public');
        if ($path === false) {
            throw new \RuntimeException('No se pudo guardar el flyer de la campaña.');
        }

        Campaign::create([
            'titulo' => $data['tipo'],
            'tipo' => $data['tipo'],
            'descripcion' => $data['descripcion'],
            'fecha_inicio' => $data['fecha'],
            'fecha_fin' => $data['fecha'],
            'hora' => $data['hora'],
            'ubicacion' => $data['lugar'],
            'animales_estimados' => $data['animales_estimados'],
            'cupos_comunitarios' => $data['cupos_comunitarios'],
            'estado' => 'publicada',
            'imagen_path' => $path,
        ]);

        return redirect()->route('director.campanas')->with('status', 'Campaña publicada correctamente.');
    }
    public function campaignUpdate(Request $r, Campaign $campaign)
    {
        $this->guard($r);
        abort_unless($this->campaignIsActive($campaign), 403, 'La campaña ya finalizó y no puede modificarse.');
        $data = $r->validate([
            'tipo' => ['required', 'string', 'max:30'],
            'fecha' => ['required', 'date'],
            'hora' => ['required', 'date_format:H:i'],
            'lugar' => ['required', 'string', 'max:255'],
            'animales_estimados' => ['required', 'integer', 'min:0', 'max:100000'],
            'cupos_comunitarios' => ['required', 'integer', 'min:0', 'max:100000'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'flyer' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $path = $r->file('flyer')?->store('campanas', 'public');
        if ($r->hasFile('flyer') && $path === false) {
            throw new \RuntimeException('No se pudo guardar el flyer de la campaña.');
        }
        $oldPath = $campaign->imagen_path;

        try {
            $campaign->update([
                'titulo' => $data['tipo'],
                'tipo' => $data['tipo'],
                'descripcion' => $data['descripcion'],
                'fecha_inicio' => $data['fecha'],
                'fecha_fin' => $data['fecha'],
                'hora' => $data['hora'],
                'ubicacion' => $data['lugar'],
                'animales_estimados' => $data['animales_estimados'],
                'cupos_comunitarios' => $data['cupos_comunitarios'],
                'imagen_path' => $path ?: $oldPath,
            ]);
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        if ($path && $oldPath && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('director.campanas')->with('status', 'Campaña actualizada correctamente.');
    }
    public function campaignUpdateStatus(Request $r, Campaign $campaign)
    {
        $this->guard($r);
        abort_unless($this->campaignIsActive($campaign), 403, 'La campaña ya finalizó y sus acciones están deshabilitadas.');
        $data = $r->validate(['estado' => ['required', Rule::in(['cancelada', 'cerrada'])]]);
        abort_unless($campaign->estado === 'publicada', 422, 'Solo se pueden cerrar o cancelar campañas publicadas.');
        $campaign->update(['estado' => $data['estado']]);

        return redirect()->route('director.campanas')->with(
            'status',
            $data['estado'] === 'cancelada' ? 'Campaña cancelada.' : 'Campaña cerrada.',
        );
    }
    public function support(Request $r){$this->guard($r);$items=SupportTicket::with('user')->latest()->paginate(12);return view('director.support',compact('items'));}
    public function storeSupport(Request $r)
    {
        $this->guard($r);
        $data = $r->validate([
            'asunto' => ['required', 'string', 'max:180'],
            'tipo_falla' => ['required', Rule::in(['Acceso al sistema', 'Error al cargar información', 'Problema con un formulario', 'Problema de rendimiento', 'Error en reportes', 'Otro problema'])],
            'descripcion' => ['required', 'string', 'max:4000'],
        ]);

        $ticket = SupportTicket::create([
            'user_id' => $r->user()->id,
            ...$data,
            'estado' => 'pendiente',
            'numero_ticket' => 'ST-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
        ]);

        return redirect()->route('director.soporte')->with('status', 'Ticket '.$ticket->numero_ticket.' creado correctamente.');
    }
    public function profile(Request $r){$this->guard($r);return view('director.profile');}
    public function updateEmail(Request $r){$this->guard($r);$d=$r->validate(['email'=>['required','email','max:255','lowercase',Rule::unique('users','email')->ignore($r->user()->id)],'current_password'=>'required|current_password']);$u=$r->user();$oldEmail=$u->email;$u->email=$d['email'];$u->email_verified_at=null;$u->save();$u->sendEmailVerificationNotification();try{\Illuminate\Support\Facades\Notification::route('mail',$oldEmail)->notify(new \App\Notifications\EmailChangedNotification($d['email']));}catch(\Throwable $e){report($e);}return redirect()->route('verification.notice')->with('status','Correo actualizado. Confirma el nuevo correo para volver a usar el panel.');}
    public function updatePassword(Request $r){$this->guard($r);$d=$r->validate(['current_password'=>'required|current_password','password'=>['required','confirmed',\Illuminate\Validation\Rules\Password::min(10)->mixedCase()->numbers()->symbols()]]);$u=$r->user();$u->password=$d['password'];$u->save();try{$u->notify(new \App\Notifications\PasswordChangedNotification());}catch(\Throwable $e){report($e);}return back()->with('status','Contraseña actualizada correctamente.');}
    public function notifications(Request $r){$this->guard($r);$notifications=$r->user()->portalNotifications()->latest()->paginate(15);$unreadCount=$r->user()->portalNotifications()->whereNull('leida_at')->count();return view('director.notifications',compact('notifications','unreadCount'));}
    public function markRead(Request $r){$this->guard($r);$r->user()->portalNotifications()->whereNull('leida_at')->update(['leida_at'=>now()]);return back()->with('status','Notificaciones marcadas como leídas.');}
    public function analytics(Request $r)
    {
        $this->guard($r);

        $validated = $r->validate([
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
        ]);

        $start = Carbon::parse($validated['fecha_desde'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $end = Carbon::parse($validated['fecha_hasta'] ?? now()->toDateString())->endOfDay();
        $range = [$start, $end];

        $requestItems = CitizenRequest::with('user')->whereBetween('created_at', $range)->latest()->get();
        $caseItems = CaseReport::with('user')->whereBetween('created_at', $range)->latest()->get();
        $animalItems = Animal::with('user')->whereBetween('created_at', $range)->latest()->get();
        $campaignItems = Campaign::whereBetween('created_at', $range)->latest()->get();
        $veterinaryItems = AnimalVeterinaryAttention::with('animal')->whereBetween('attended_at', [$start->toDateString(), $end->toDateString()])->orderByDesc('attended_at')->get();
        $sterilizationItems = AnimalSterilization::with('animal')->whereBetween('sterilized_at', [$start->toDateString(), $end->toDateString()])->orderByDesc('sterilized_at')->get();
        $vaccinationItems = AnimalRabiesVaccination::with('animal')->whereBetween('vaccinated_at', [$start->toDateString(), $end->toDateString()])->orderByDesc('vaccinated_at')->get();

        $requestStates = $requestItems->countBy('estado');
        $caseStates = $caseItems->countBy('estado');
        $requestApproved = (int) $requestStates->get('aprobada', 0);
        $requestRejected = (int) $requestStates->get('rechazada', 0);
        $requestPending = (int) $requestStates->get('pendiente', 0);
        $caseResolved = (int) $caseStates->get('resuelto', 0);
        $caseRejected = (int) $caseStates->get('rechazada', 0);
        $casePending = (int) $caseStates->get('pendiente', 0);
        $positive = $requestApproved + $caseResolved;
        $negative = $requestRejected + $caseRejected;
        $pending = $requestPending + $casePending;
        $outcomeMaximum = max($positive, $negative, $pending, 1);

        return view('director.reports', [
            'start' => $start, 'end' => $end,
            'requestItems' => $requestItems, 'caseItems' => $caseItems,
            'animalItems' => $animalItems, 'campaignItems' => $campaignItems,
            'veterinaryItems' => $veterinaryItems, 'sterilizationItems' => $sterilizationItems,
            'vaccinationItems' => $vaccinationItems,
            'requestTotal' => $requestItems->count(), 'requestApproved' => $requestApproved,
            'requestRejected' => $requestRejected, 'requestPending' => $requestPending,
            'caseTotal' => $caseItems->count(), 'caseResolved' => $caseResolved,
            'caseRejected' => $caseRejected, 'casePending' => $casePending,
            'animalTotal' => $animalItems->count(), 'campaignTotal' => $campaignItems->count(),
            'veterinaryTotal' => $veterinaryItems->count(), 'sterilizationTotal' => $sterilizationItems->count(),
            'vaccinationTotal' => $vaccinationItems->count(),
            'positive' => $positive, 'negative' => $negative, 'pending' => $pending,
            'outcomeMaximum' => $outcomeMaximum,
        ]);
    }
}
