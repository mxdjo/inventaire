<?php

namespace Database\Seeders;

use App\Enums\Fonction;
use App\Enums\Role;
use App\Models\Centre;
use App\Models\Coordination;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Données de DÉMONSTRATION (php artisan db:seed). Jamais en production :
 * le premier administrateur se crée avec « php artisan eck:creer-admin ».
 *
 * Comptes de démonstration (mot de passe : demo12345) :
 *   admin, admin2 (administrateurs), awa (responsable de la coordination Jeunesse),
 *   koffi (adjoint de la coordination Logistique), diallo (directeur local de la Palmeraie).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Les données de démonstration sont interdites en production.');
        }

        $jeunesse = Coordination::firstOrCreate(['nom' => 'Coordination Jeunesse']);
        $logistique = Coordination::firstOrCreate(['nom' => 'Coordination Logistique']);

        $comptes = [
            ['admin', 'Admin Démo', Role::Admin, null, null],
            ['admin2', 'Second Admin Démo', Role::Admin, null, null],
            ['awa', 'Awa Koné', Role::Responsable, $jeunesse, Fonction::Responsable],
            ['koffi', 'Koffi Yao', Role::Responsable, $logistique, Fonction::Adjoint],
        ];
        $users = [];
        foreach ($comptes as [$identifiant, $nom, $role, $coordination, $fonction]) {
            $users[$identifiant] = User::firstOrCreate(['identifiant' => $identifiant], [
                'name' => $nom,
                'role' => $role,
                'coordination_id' => $coordination?->id,
                'fonction' => $fonction,
                'password' => 'demo12345',
                'doit_changer_mot_de_passe' => false,
            ]);
        }

        // Référentiel réel (25 centres, emplacements de la Palmeraie).
        $this->command?->callSilent('eck:referentiel');
        $centres = ['PALM' => Centre::where('code_court', 'PALM')->firstOrFail(), 'COCO' => Centre::where('code_court', 'COCO')->firstOrFail()];

        $users['diallo'] = User::firstOrCreate(['identifiant' => 'diallo'], [
            'name' => 'Moussa Diallo',
            'role' => Role::Responsable,
            'centre_id' => $centres['PALM']->id,
            'fonction' => Fonction::DirecteurLocal,
            'password' => 'demo12345',
            'doit_changer_mot_de_passe' => false,
        ]);

        $this->call(DemoMaterielSeeder::class, parameters: ['users' => $users, 'centres' => $centres]);
    }
}
