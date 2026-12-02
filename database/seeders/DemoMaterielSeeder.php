<?php

namespace Database\Seeders;

use App\Actions\Materiels;
use App\Models\Categorie;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Materiel;
use App\Models\SousCategorie;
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
        // [centre, type, sous-catégorie, désignation, emplacement, responsable, quantité, état]
        $articles = [
            ['PALM', 'mobilier', 'CHA', 'Chaise en plastique', 'Salle Wah Z', 'awa', 107, 'bon'],
            ['PALM', 'mobilier', 'CHA', 'Chaise VIP', 'Salle de réunion RESA', 'awa', 12, 'bon'],
            ['PALM', 'mobilier', 'TAB', 'Table de conférence', 'Salle de réunion RESA', 'awa', 2, 'bon'],
            ['PALM', 'mobilier', 'VEN', 'Ventilateur sur pied', 'Salle Wah Z', 'koffi', 4, 'en_panne'],
            ['PALM', 'mobilier', 'MIC', 'Micro sans fil', 'Sonorisation', 'koffi', 3, 'use'],
            ['PALM', 'mobilier', 'IMP', 'Imprimante laser', 'Bureau Informatique', null, 1, 'neuf'],
            ['PALM', 'immobilier', 'ENS', 'Enseigne lumineuse', 'À l\'entrée du centre ECK', null, 1, 'bon'],
            ['PALM', 'immobilier', 'PRJ', 'Projecteur solaire', 'Cour', 'koffi', 6, 'use'],
            ['COCO', 'mobilier', 'FAU', 'Fauteuil', 'Salle de classe', 'awa', 3, 'bon'],
        ];
        foreach ($articles as [$centre, $type, $sousCat, $designation, $emplacement, $resp, $quantite, $etat]) {
            $sc = SousCategorie::where('code', $sousCat)->firstOrFail();
            $actions->creer($users['admin'], $centres[$centre], [
                'type' => $type,
                'sous_categorie_id' => $sc->id,
                'categorie_id' => $sc->categorie_id ?? Categorie::where('code', 'MOB')->value('id'),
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
