<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Waar gaat iemand naartoe na het inloggen of registreren?
 *
 * Laravel onthoudt de pagina die je wilde openen (intended). Daar sturen we je alleen
 * naartoe als jouw rol daar mag komen. Anders ga je naar je eigen scherm (/dashboard).
 */
class LoginRedirect
{
    public static function for(User $user): RedirectResponse
    {
        // pull: ophalen én meteen uit de sessie halen, zodat hij niet blijft hangen
        $intended = session()->pull('url.intended');

        if ($intended && self::roleMayVisit($user, $intended)) {
            return redirect()->to($intended);
        }

        return redirect(route('dashboard', absolute: false));
    }

    /**
     * Mag iemand met deze rol deze pagina openen? We kijken naar de middleware van de route.
     */
    public static function roleMayVisit(User $user, string $url): bool
    {
        // Alleen pagina's van onze eigen site
        $host = parse_url($url, PHP_URL_HOST);
        if ($host !== null && $host !== request()->getHost()) {
            return false;
        }

        // Welke route hoort bij deze url?
        try {
            $route = app('router')->getRoutes()->match(Request::create($url, 'GET'));
        } catch (HttpException) {
            // Bestaat niet (404) of is geen pagina die je kunt openen
            return false;
        }

        // De "vang alles"-route voor onbekende pagina's telt niet
        if ($route->isFallback) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            // Bijvoorbeeld "role:keuken": dan moet de rol precies keuken zijn
            if (str_starts_with($middleware, 'role:') && $user->role !== substr($middleware, 5)) {
                return false;
            }

            // De winkelmand is alleen voor klanten (en gasten, maar je bent nu ingelogd)
            if ($middleware === 'klant-of-gast' && $user->role !== 'klant') {
                return false;
            }
        }

        return true;
    }
}
