<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCitizen
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->role === 'ciudadano', 403, 'Esta sección es exclusiva para ciudadanos.');

        return $next($request);
    }
}
