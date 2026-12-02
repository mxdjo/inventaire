<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Passage de deux états (bon / pas bon) à la liste détaillée (voir App\Enums\Etat).
 * Le matériel « pas bon » devient « abîmé ». Les lignes d'inventaire ne sont PAS
 * réécrites (les inventaires clos sont gelés) : l'ancienne valeur y reste autorisée.
 */
return new class extends Migration
{
    private const NOUVEAUX = "'neuf', 'bon', 'use', 'abime', 'en_panne', 'hors_service', 'a_verifier'";

    public function up(): void
    {
        DB::statement('ALTER TABLE materiels DROP CONSTRAINT materiels_etat_check');
        DB::update("UPDATE materiels SET etat = 'abime' WHERE etat = 'pas_bon'");
        DB::statement('ALTER TABLE materiels ADD CONSTRAINT materiels_etat_check CHECK (etat IN ('.self::NOUVEAUX.'))');

        DB::statement('ALTER TABLE inventaire_lignes DROP CONSTRAINT lignes_verif_etat_check');
        DB::statement('ALTER TABLE inventaire_lignes ADD CONSTRAINT lignes_verif_etat_check CHECK (verification_etat IN ('.self::NOUVEAUX.", 'pas_bon'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE materiels DROP CONSTRAINT materiels_etat_check');
        DB::update("UPDATE materiels SET etat = CASE WHEN etat IN ('neuf', 'bon', 'use') THEN 'bon' ELSE 'pas_bon' END");
        DB::statement("ALTER TABLE materiels ADD CONSTRAINT materiels_etat_check CHECK (etat IN ('bon', 'pas_bon'))");
    }
};
