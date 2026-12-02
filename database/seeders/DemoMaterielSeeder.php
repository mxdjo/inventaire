<?php

namespace Database\Seeders;

use App\Actions\Materiels;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Materiel;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Quelques articles de démonstration, créés via les actions métier (donc journalisés). */
class DemoMaterielSeeder extends Seeder
{
    /**
     * @param  array<string, User>  $users
     * @param  array<string, Centre>  $centres
     */
    public function run(array $users, array $centres): void
    {
        if (Materiel::exists()) {
            return;
        }
        $actions = app(Materiels::class);
        $articles = [
            ['PALM', 'mobilier', 'Chaise en plastique', 'Salle de réunion', 'awa', 40, 'bon'],
            ['PALM', 'mobilier', 'Table de conférence', 'Salle de réunion', 'awa', 2, 'bon'],
            ['PALM', 'mobilier', 'Ventilateur', 'Réfectoire', 'koffi', 4, 'en_panne'],
            ['PALM', 'immobilier', 'Forage', 'Cour', 'koffi', 1, 'bon'],
            ['PALM', 'mobilier', 'Vidéoprojecteur', 'Bureau administratif', null, 1, 'neuf'],
            ['COCO', 'mobilier', 'Climatiseur', 'Salle de classe', 'awa', 3, 'bon'],
            ['COCO', 'immobilier', 'Château d’eau', 'Cour', null, 1, 'use'],
        ];
        foreach ($articles as [$centre, $type, $designation, $emplacement, $resp, $quantite, $etat]) {
            $actions->creer($users['admin'], $centres[$centre], [
                'type' => $type,
                'designation' => $designation,
                'emplacement_id' => Emplacement::firstOrCreate(['centre_id' => $centres[$centre]->id, 'nom' => $emplacement])->id,
                'responsable_id' => $resp ? $users[$resp]->id : null,
                'quantite' => $quantite,
                'etat' => $etat,
                'date_acquisition' => now()->subMonths(rand(1, 36))->toDateString(),
            ]);
        }
    }
}
