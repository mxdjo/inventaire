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

        // En développement et en test, signale les chargements paresseux
        // et les attributs inexistants plutôt que de les ignorer.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Mots de passe : 10 caractères minimum, avec lettres et chiffres.
        Password::defaults(fn () => Password::min(10)->letters()->numbers());
    }
}
