<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $publicCampaigns = Campaign::query()
            ->where('estado', 'publicada')
            ->where(fn ($query) => $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', today()))
            ->orderByRaw('fecha_inicio IS NULL')
            ->orderBy('fecha_inicio')
            ->take(6)
            ->get();

        return view('home', compact('publicCampaigns'));
    }
}
