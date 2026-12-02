<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\UpdateCampaignStatusRequest;
use App\Models\Campaign;
use App\Services\CampaignManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureDirector($request);
        Gate::authorize('viewAny', Campaign::class);
        $items = Campaign::latest()->paginate(12);

        return view('director.list', ['page' => 'campanas', 'title' => 'Campañas', 'items' => $items]);
    }

    public function create(Request $request): View
    {
        $this->ensureDirector($request);
        Gate::authorize('create', Campaign::class);

        return view('director.campaign-form');
    }

    public function edit(Request $request, Campaign $campaign): View
    {
        $this->ensureDirector($request);
        Gate::authorize('update', $campaign);
        abort_unless($this->isActive($campaign), 403, 'La campaña ya finalizó y no puede editarse.');
        $description = Str::before($campaign->descripcion, '\\nAnimales estimados:');
        if ($description === $campaign->descripcion) {
            $description = Str::before($campaign->descripcion, "\nAnimales estimados:");
        }
        $campaign->setAttribute('descripcion', $description);

        return view('director.campaign-form', compact('campaign'));
    }

    public function store(StoreCampaignRequest $request, CampaignManagementService $campaigns): RedirectResponse
    {
        $this->ensureDirector($request);
        Gate::authorize('create', Campaign::class);
        $campaigns->create($request->validated(), $request->file('flyer'));

        return redirect()->route('director.campanas')->with('status', 'Campaña publicada correctamente.');
    }

    public function update(
        StoreCampaignRequest $request,
        Campaign $campaign,
        CampaignManagementService $campaigns,
    ): RedirectResponse {
        $this->ensureDirector($request);
        Gate::authorize('update', $campaign);
        abort_unless($this->isActive($campaign), 403, 'La campaña ya finalizó y no puede modificarse.');
        $campaigns->update($campaign, $request->validated(), $request->file('flyer'));

        return redirect()->route('director.campanas')->with('status', 'Campaña actualizada correctamente.');
    }

    public function updateStatus(UpdateCampaignStatusRequest $request, Campaign $campaign): RedirectResponse
    {
        $this->ensureDirector($request);
        Gate::authorize('changeStatus', $campaign);
        abort_unless($this->isActive($campaign), 403, 'La campaña ya finalizó y sus acciones están deshabilitadas.');
        $data = $request->validated();
        abort_unless($campaign->estado === 'publicada', 422, 'Solo se pueden cerrar o cancelar campañas publicadas.');
        $campaign->update(['estado' => $data['estado']]);

        return redirect()->route('director.campanas')->with(
            'status',
            $data['estado'] === 'cancelada' ? 'Campaña cancelada.' : 'Campaña cerrada.',
        );
    }

    private function isActive(Campaign $campaign): bool
    {
        $limit = $campaign->fecha_fin ?: $campaign->fecha_inicio;

        return ! $limit || $limit->isToday() || $limit->isFuture();
    }

    private function ensureDirector(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['director', 'administrador'], true), 403, 'Acceso exclusivo a dirección.');
    }
}
