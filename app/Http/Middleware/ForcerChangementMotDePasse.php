<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tant que doit_changer_mot_de_passe est vrai (première connexion ou
 * mot de passe réinitialisé par un administrateur), seules la page de
 * changement de mot de passe et la déconnexion sont accessibles.
 */
class ForcerChangementMotDePasse
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->doit_changer_mot_de_passe
            && ! $request->routeIs('mot-de-passe.*', 'user-password.update', 'logout')) {
            if ($request->expectsJson()) {
                abort(403, 'Vous devez d’abord changer votre mot de passe.');
            }

            return redirect()->route('mot-de-passe.edit');
        }

        return $next($request);
    }
}
