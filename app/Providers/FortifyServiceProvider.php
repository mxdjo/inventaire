<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Seules les routes de connexion et de déconnexion sont utilisées :
        // elles sont déclarées explicitement dans routes/web.php.
        Fortify::ignoreRoutes();
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));

        // Connexion par identifiant (insensible à la casse). Les comptes
        // désactivés ou supprimés sont refusés avec le même message générique,
        // pour ne pas révéler quels identifiants existent.
        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::where('identifiant', mb_strtolower(trim((string) $request->input('identifiant'))))->first();

            if ($user && $user->peutSeConnecter() && Hash::check((string) $request->input('password'), $user->password)) {
                $user->forceFill(['derniere_connexion_at' => now()])->save();

                return $user;
            }

            return null;
        });

        // 5 tentatives par minute pour un même couple identifiant + IP,
        // et 20 par minute pour une même IP (tous identifiants confondus).
        RateLimiter::for('login', function (Request $request) {
            $identifiant = Str::transliterate(Str::lower((string) $request->input(Fortify::username())));

            return [
                Limit::perMinute(5)->by($identifiant.'|'.$request->ip()),
                Limit::perMinute(20)->by('ip|'.$request->ip()),
            ];
        });
    }
}
