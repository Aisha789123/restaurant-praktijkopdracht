<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Laat alleen gebruikers met de juiste rol door.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // Heeft de gebruiker een andere rol? Dan stoppen we hier.
        if ($request->user()->role !== $role) {
            abort(403, 'Hier mag je niet komen.');
        }

        return $next($request);
    }
}