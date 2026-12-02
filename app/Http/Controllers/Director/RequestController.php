<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScheduleCitizenRequest;
use App\Http\Requests\UpdateCitizenRequestStatusRequest;
use App\Models\CitizenRequest;
use App\Models\PortalNotification;
use App\Notifications\BrandedEmailNotification;
use App\Services\AdminAuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureDirector($request);
        $query = CitizenRequest::with(['user', 'animal', 'requestType', 'requestStatus'])->latest();
        if ($request->filled('estado')) {
            $query->whereHas('requestStatus', fn ($status) => $status->where('codigo', $request->query('estado')));
        }
        if ($request->filled('tipo') && ctype_digit((string) $request->query('tipo'))) {
            $query->where('request_type_id', (int) $request->query('tipo'));
        }

        return view('director.list', [
            'page' => 'solicitudes',
            'title' => 'Solicitudes',
            'items' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function show(Request $request, CitizenRequest $item): View
    {
        $this->ensureDirector($request);
        Gate::authorize('view', $item);
        $item->load(['user', 'animal']);

        return view('director.detail', ['kind' => 'solicitud', 'item' => $item]);
    }

    public function approval(Request $request, CitizenRequest $item): View
    {
        $this->ensureDirector($request);
        abort_unless($item->estado === 'aprobada' && $item->tipo !== 'inspeccion_local', 404);
        $item->load('user');

        return view('documents.request-approval', ['item' => $item, 'audience' => 'director']);
    }

    public function inspectionAval(Request $request, CitizenRequest $item): View
    {
        $this->ensureDirector($request);
        abort_unless(
            $item->estado === 'aprobada'
            && data_get($item->datos, 'fecha_inspeccion')
            && data_get($item->datos, 'hora_inspeccion'),
            404
        );
        $item->load('user');

        return view('citizen.requests.inspection-aval', ['citizenRequest' => $item]);
    }

    public function file(Request $request, CitizenRequest $item, string $key)
    {
        $this->ensureDirector($request);
        Gate::authorize('view', $item);
        $documents = $item->documentos ?? [];
        abort_unless(is_array($documents) && array_key_exists($key, $documents), 404);
        $path = $documents[$key];
        abort_unless(is_string($path) && $path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path));
    }

    public function schedule(ScheduleCitizenRequest $request, CitizenRequest $item): RedirectResponse
    {
        $this->ensureDirector($request);
        abort_unless($item->estado === 'aprobada', 403, 'Solo puedes agendar solicitudes aprobadas.');
        $validated = $request->validated();
        $action = $validated['action'];
        $data = $item->datos ?? [];

        if ($action === 'inspeccion') {
            abort_unless($item->tipo === 'establecimiento_comercial', 403);
            $data['fecha_inspeccion'] = $validated['fecha_inspeccion'];
            $data['hora_inspeccion'] = $validated['hora_inspeccion'];
            $data['inspeccion_realizada'] = false;
            $message = 'Se agendó la inspección del establecimiento.';
            $title = 'Inspección de establecimiento agendada';
            $notification = 'La inspección de tu establecimiento para la solicitud '.$item->numero_solicitud
                .' está programada para el '.Carbon::parse($validated['fecha_inspeccion'])->format('d/m/Y')
                .' a las '.$validated['hora_inspeccion'].'.';
        } elseif ($action === 'inspeccion_realizada') {
            abort_unless(
                $item->tipo === 'establecimiento_comercial'
                && data_get($data, 'fecha_inspeccion')
                && data_get($data, 'hora_inspeccion'),
                422
            );
            $data['inspeccion_realizada'] = true;
            $message = 'La inspección quedó marcada como realizada. Ya puedes programar la cita del ciudadano.';
            $title = 'Inspección realizada';
            $notification = 'La inspección de tu establecimiento para la solicitud '.$item->numero_solicitud
                .' fue marcada como realizada. La Dirección coordinará la cita correspondiente.';
        } else {
            if ($item->tipo === 'establecimiento_comercial') {
                abort_unless(data_get($data, 'inspeccion_realizada') === true, 422, 'Primero debes marcar la inspección como realizada.');
            }
            $data['fecha_cita'] = $validated['fecha_cita'];
            $data['hora_cita'] = $validated['hora_cita'];
            $message = 'La cita del ciudadano quedó agendada.';
            $title = 'Cita de atención agendada';
            $notification = 'Tienes una cita relacionada con la solicitud '.$item->numero_solicitud
                .' el '.Carbon::parse($validated['fecha_cita'])->format('d/m/Y').' a las '.$validated['hora_cita'].'.';
        }

        $item->datos = $data;
        $item->save();
        PortalNotification::create([
            'user_id' => $item->user_id,
            'titulo' => $title,
            'mensaje' => $notification,
            'tipo' => 'solicitud',
            'url' => route('ciudadano.solicitudes'),
        ]);

        if ($action === 'cita' && $item->user) {
            try {
                $item->user->notify(new BrandedEmailNotification(
                    'Cita asignada para tu solicitud - Protección Animal Carrizal',
                    'Tu cita ha sido asignada',
                    'Hola '.($item->user->nombre ?? ''),
                    ['La Dirección de Protección Animal asignó una fecha y hora para atender tu solicitud.'],
                    [
                        'Número de solicitud' => $item->numero_solicitud,
                        'Fecha de la cita' => Carbon::parse($data['fecha_cita'])->format('d/m/Y'),
                        'Hora de la cita' => $data['hora_cita'],
                        'Tipo de solicitud' => (string) $item->tipo,
                    ],
                    'Consultar mis solicitudes',
                    route('ciudadano.solicitudes')
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('director.solicitudes.detalle', $item)->with('status', $message);
    }

    public function update(
        UpdateCitizenRequestStatusRequest $request,
        CitizenRequest $item,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->ensureDirector($request);
        $data = $request->validated();
        $previousStatus = $item->estado;
        $item->motivo_rechazo = $data['estado'] === 'rechazada' ? ($data['motivo_rechazo'] ?? '') : null;
        $item->estado = $data['estado'];
        $item->aprobado_at = $data['estado'] === 'aprobada' ? now() : null;
        $item->save();
        $auditLogger->record($request, 'decision_solicitud', 'Solicitud '.$item->numero_solicitud.': '.$previousStatus.' -> '.$data['estado']);

        if ($previousStatus !== $data['estado'] && in_array($data['estado'], ['aprobada', 'rechazada'], true) && $item->user) {
            $approved = $data['estado'] === 'aprobada';
            $details = ['Número de solicitud' => $item->numero_solicitud, 'Tipo de solicitud' => (string) $item->tipo];
            if ($approved) {
                $requestData = $item->datos ?? [];
                if (! empty($requestData['fecha_cita']) && ! empty($requestData['hora_cita'])) {
                    $details['Fecha de la cita'] = Carbon::parse($requestData['fecha_cita'])->format('d/m/Y');
                    $details['Hora de la cita'] = $requestData['hora_cita'];
                } else {
                    $details['Cita'] = 'La fecha y hora se comunicarán por correo cuando sean asignadas.';
                }
            } else {
                $details['Motivo del rechazo'] = $item->motivo_rechazo ?: 'No se especificó un motivo.';
            }

            try {
                $item->user->notify(new BrandedEmailNotification(
                    $approved ? 'Solicitud aprobada - Protección Animal Carrizal' : 'Solicitud rechazada - Protección Animal Carrizal',
                    $approved ? 'Tu solicitud fue aprobada' : 'Tu solicitud fue rechazada',
                    'Hola '.($item->user->nombre ?? ''),
                    [$approved ? 'La Dirección de Protección Animal aprobó tu solicitud.' : 'La Dirección de Protección Animal revisó tu solicitud y no pudo aprobarla.'],
                    $details,
                    'Consultar mis solicitudes',
                    route('ciudadano.solicitudes')
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('director.solicitudes.detalle', $item)->with('status', 'Estado de la solicitud actualizado.');
    }

    private function ensureDirector(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['director', 'administrador'], true), 403, 'Acceso exclusivo a dirección.');
    }
}
