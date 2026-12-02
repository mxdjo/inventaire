<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Centre;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Données de DÉMONSTRATION (php artisan db:seed). Jamais en production :
 * le premier administrateur se crée avec « php artisan eck:creer-admin ».
 *
 * Comptes de démonstration (mot de passe : demo12345) :
 *   admin, admin2 (administrateurs), awa, koffi (responsables).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Les données de démonstration sont interdites en production.');
        }

        $comptes = [
            ['admin', 'Admin Démo', Role::Admin],
            ['admin2', 'Second Admin Démo', Role::Admin],
            ['awa', 'Awa Koné', Role::Responsable],
            ['koffi', 'Koffi Yao', Role::Responsable],
        ];
        $users = [];
        foreach ($comptes as [$identifiant, $nom, $role]) {
            $users[$identifiant] = User::firstOrCreate(['identifiant' => $identifiant], [
                'name' => $nom,
                'role' => $role,
                'password' => 'demo12345',
                'doit_changer_mot_de_passe' => false,
            ]);
        }

        $centres = [];
        foreach ([['Centre ECK de la Palmeraie', 'PALM'], ['Centre ECK de Cocody', 'COCO']] as [$nom, $code]) {
            $centres[$code] = Centre::firstOrCreate(['nom' => $nom], ['code_court' => $code, 'created_by' => $users['admin']->id]);
        }

        if (class_exists(DemoMaterielSeeder::class)) {
            $this->call(DemoMaterielSeeder::class, parameters: ['users' => $users, 'centres' => $centres]);
        }
    }
}
