<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnalyticsDateRangeRequest;
use App\Http\Requests\UpdateCaseReportRequest;
use App\Models\Animal;
use App\Models\AnimalRabiesVaccination;
use App\Models\AnimalSterilization;
use App\Models\AnimalVeterinaryAttention;
use App\Models\Campaign;
use App\Models\CaseReport;
use App\Models\CitizenRequest;
use App\Notifications\BrandedEmailNotification;
use App\Services\AdminAuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureDirector($request);
        $query = CaseReport::with('user')->latest();
        if ($request->filled('estado')) {
            $query->where('estado', $request->query('estado'));
        }
        if ($request->filled('tipo')) {
            $query->where('tipo', $request->query('tipo'));
        }

        return view('director.list', [
            'page' => 'reportes',
            'title' => 'Reportes ciudadanos',
            'items' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function evidence(Request $request, CaseReport $item, int $index)
    {
        $this->ensureDirector($request);
        Gate::authorize('view', $item);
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

    public function show(Request $request, CaseReport $item): View
    {
        $this->ensureDirector($request);
        Gate::authorize('view', $item);
        $item->load('user');

        return view('director.detail', ['kind' => 'reporte', 'item' => $item]);
    }

    public function update(
        UpdateCaseReportRequest $request,
        CaseReport $item,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->ensureDirector($request);
        $data = $request->validated();
        $previousStatus = $item->estado;
        $item->estado = $data['estado'];
        $item->motivo_rechazo = $data['estado'] === 'rechazada' ? ($data['motivo_rechazo'] ?? '') : null;
        $item->save();
        $auditLogger->record($request, 'decision_reporte', 'Reporte '.$item->numero_reporte.': '.$previousStatus.' -> '.$data['estado']);

        if ($previousStatus !== $data['estado'] && in_array($data['estado'], ['resuelto', 'rechazada'], true) && $item->user) {
            $resolved = $data['estado'] === 'resuelto';
            $details = ['Número de reporte' => $item->numero_reporte, 'Tipo de reporte' => (string) $item->tipo];
            if (! $resolved) {
                $details['Motivo del rechazo'] = $item->motivo_rechazo ?: 'No se especificó un motivo.';
            }

            try {
                $item->user->notify(new BrandedEmailNotification(
                    $resolved ? 'Reporte resuelto - Protección Animal Carrizal' : 'Reporte rechazado - Protección Animal Carrizal',
                    $resolved ? 'Tu reporte fue resuelto' : 'Tu reporte fue rechazado',
                    'Hola '.($item->user->nombre ?? ''),
                    [$resolved ? 'La Dirección de Protección Animal actualizó tu reporte y lo marcó como resuelto.' : 'La Dirección de Protección Animal revisó tu reporte y no pudo aceptarlo.'],
                    $details,
                    'Consultar mis reportes',
                    route('ciudadano.reportes')
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('director.reportes.detalle', $item)->with('status', 'Estado del reporte actualizado.');
    }

    public function analytics(AnalyticsDateRangeRequest $request): View
    {
        $this->ensureDirector($request);
        $validated = $request->validated();
        $start = Carbon::parse($validated['fecha_desde'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $end = Carbon::parse($validated['fecha_hasta'] ?? now()->toDateString())->endOfDay();
        $range = [$start, $end];

        $requestItems = CitizenRequest::with('user')->whereBetween('created_at', $range)->latest()->get();
        $caseItems = CaseReport::with('user')->whereBetween('created_at', $range)->latest()->get();
        $animalItems = Animal::with('user')->whereBetween('created_at', $range)->latest()->get();
        $campaignItems = Campaign::whereBetween('created_at', $range)->latest()->get();
        $veterinaryItems = AnimalVeterinaryAttention::with('animal')
            ->whereBetween('attended_at', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('attended_at')->get();
        $sterilizationItems = AnimalSterilization::with('animal')
            ->whereBetween('sterilized_at', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('sterilized_at')->get();
        $vaccinationItems = AnimalRabiesVaccination::with('animal')
            ->whereBetween('vaccinated_at', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('vaccinated_at')->get();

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

        return view('director.reports', [
            'start' => $start,
            'end' => $end,
            'requestItems' => $requestItems,
            'caseItems' => $caseItems,
            'animalItems' => $animalItems,
            'campaignItems' => $campaignItems,
            'veterinaryItems' => $veterinaryItems,
            'sterilizationItems' => $sterilizationItems,
            'vaccinationItems' => $vaccinationItems,
            'requestTotal' => $requestItems->count(),
            'requestApproved' => $requestApproved,
            'requestRejected' => $requestRejected,
            'requestPending' => $requestPending,
            'caseTotal' => $caseItems->count(),
            'caseResolved' => $caseResolved,
            'caseRejected' => $caseRejected,
            'casePending' => $casePending,
            'animalTotal' => $animalItems->count(),
            'campaignTotal' => $campaignItems->count(),
            'veterinaryTotal' => $veterinaryItems->count(),
            'sterilizationTotal' => $sterilizationItems->count(),
            'vaccinationTotal' => $vaccinationItems->count(),
            'positive' => $positive,
            'negative' => $negative,
            'pending' => $pending,
            'outcomeMaximum' => max($positive, $negative, $pending, 1),
        ]);
    }

    private function ensureDirector(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['director', 'administrador'], true), 403, 'Acceso exclusivo a dirección.');
    }
}
