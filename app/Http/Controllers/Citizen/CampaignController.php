<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'ciudadano', 403, 'Esta sección es exclusiva para ciudadanos.');
        Gate::authorize('viewAny', Campaign::class);
        $campaigns = Campaign::query()
            ->where('estado', 'publicada')
            ->where(fn ($query) => $query
                ->where(fn ($dates) => $dates->whereNull('fecha_fin')->whereDate('fecha_inicio', '>=', today()))
                ->orWhereDate('fecha_fin', '>=', today()))
            ->orderBy('fecha_inicio')
            ->paginate(9);

        return view('citizen.campaigns', compact('campaigns'));
    }
}
