<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de démonstration uniquement (ajoutées à l'étape 2).
     * Jamais en production : le premier administrateur se crée avec
     * « php artisan eck:creer-admin ».
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Les données de démonstration sont interdites en production.');
        }
    }
}
