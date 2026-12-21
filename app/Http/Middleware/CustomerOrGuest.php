<?php

namespace App\Http\Middleware;

use App\Services\Cart;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerOrGuest
{
    /**
     * Laat alleen gasten en klanten door. Eigenaar, keuken en bezorger stoppen we hier.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Cart::canUse()) {
            abort(403, 'De winkelmand is alleen voor klanten.');
        }

        return $next($request);
    }
}
