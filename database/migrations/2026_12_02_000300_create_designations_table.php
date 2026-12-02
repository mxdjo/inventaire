<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Liste de référence des désignations pour l'autocomplétion.
 * Liste PROVISOIRE reprise de la maquette, en attendant celle de Mario
 * (à charger avec « php artisan eck:designations fichier.txt »).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Recherche insensible aux accents (« ecran » trouve « Écran »).
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');

        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->string('libelle')->unique();
            $table->timestampsTz();
        });

        $liste = ['Table', 'Table de conférence', 'Chaise', 'Chaise en plastique', 'Fauteuil', 'Banc', 'Bureau', 'Armoire',
            'Armoire métallique', 'Étagère', 'Classeur', 'Tableau blanc', 'Tableau noir', 'Lit', 'Matelas', 'Ordinateur de bureau',
            'Ordinateur portable', 'Imprimante', 'Photocopieuse', 'Vidéoprojecteur', 'Écran', 'Téléviseur', 'Climatiseur',
            'Ventilateur', 'Réfrigérateur', 'Congélateur', 'Groupe électrogène', 'Onduleur', 'Sonorisation', 'Microphone',
            'Haut-parleur', 'Extincteur', 'Bâtiment', 'Salle de réunion', 'Salle de classe', 'Bureau administratif', 'Clôture',
            'Portail', 'Forage', 'Château d’eau', 'Toilettes', 'Cuisine', 'Réfectoire', 'Dortoir', 'Chapelle', 'Terrain'];

        DB::table('designations')->insert(array_map(fn ($l) => ['libelle' => $l, 'created_at' => now(), 'updated_at' => now()], $liste));
    }

    public function down(): void
    {
        Schema::dropIfExists('designations');
    }
};
