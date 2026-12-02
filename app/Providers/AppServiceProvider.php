<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('fr');

        // En développement et en test, signale les attributs inexistants ou
        // ignorés plutôt que de les laisser passer silencieusement.
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Mots de passe : 10 caractères minimum, avec lettres et chiffres.
        Password::defaults(fn () => Password::min(10)->letters()->numbers());
    }
}
