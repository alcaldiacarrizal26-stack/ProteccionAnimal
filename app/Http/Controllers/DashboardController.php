<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            'administrador' => redirect('/admin'),
            'director' => redirect('/director'),
            default => redirect()->route('ciudadano.panel'),
        };
    }
}
