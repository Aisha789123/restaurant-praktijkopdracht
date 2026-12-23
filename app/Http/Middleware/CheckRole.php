<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Laat alleen gebruikers met de juiste rol door.
     * Meerdere rollen mag ook, bijvoorbeeld role:keuken,bezorger.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Heeft de gebruiker een andere rol? Dan stoppen we hier.
        if (! in_array($request->user()->role, $roles, true)) {
            abort(403, 'Hier mag je niet komen.');
        }

        return $next($request);
    }
}
