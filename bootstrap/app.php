<?php

use App\Http\Middleware\CompteActif;
use App\Http\Middleware\EntetesSecurite;
use App\Http\Middleware\ExigeCentreDeTravail;
use App\Http\Middleware\ForcerChangementMotDePasse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Appliqués à toutes les requêtes web : sans effet pour un visiteur non connecté.
        $middleware->appendToGroup('web', [
            EntetesSecurite::class,
            CompteActif::class,
            ForcerChangementMotDePasse::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Derrière Nginx (même machine) : HTTPS et IP réelle transmis par le proxy local.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        $middleware->alias(['centre' => ExigeCentreDeTravail::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
