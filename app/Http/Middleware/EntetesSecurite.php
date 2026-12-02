<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité HTTP. Nginx peut les doubler, mais l'application
 * les pose elle-même pour ne pas dépendre de la configuration du serveur.
 */
class EntetesSecurite
{
    public function handle(Request $request, Closure $next): Response
    {
        // Nonce pour les scripts de Vite et de Livewire (CSP).
        $nonce = Vite::useCspNonce();

        $reponse = $next($request);

        $reponse->headers->set('X-Content-Type-Options', 'nosniff');
        $reponse->headers->set('X-Frame-Options', 'DENY');
        $reponse->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $reponse->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // En développement, le serveur Vite (rechargement à chaud) est sur un autre port :
        // la CSP n'est appliquée qu'en dehors de l'environnement local.
        if (! app()->environment('local')) {
            $reponse->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                // 'unsafe-eval' : requis par Alpine.js (utilisé par Livewire) pour évaluer les directives.
                "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self'",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]));
        }

        if (app()->isProduction() && $request->isSecure()) {
            $reponse->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $reponse;
    }
}
