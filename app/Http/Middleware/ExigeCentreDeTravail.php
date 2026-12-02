<?php

namespace App\Http\Middleware;

use App\Support\CentreDeTravail;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pour les écrans d'administration liés à un centre (ajout, affectations) :
 * le centre de travail est demandé en premier s'il n'a pas encore été choisi.
 */
class ExigeCentreDeTravail
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->estAdmin() && CentreDeTravail::actuel() === null) {
            return redirect()->route('centre.choix', ['retour' => '/'.ltrim($request->path(), '/')]);
        }

        return $next($request);
    }
}
