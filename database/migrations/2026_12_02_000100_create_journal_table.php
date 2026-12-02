<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Journal d'audit en AJOUT SEUL.
 *
 * Protection à deux niveaux :
 *  - application : le modèle Journal refuse toute mise à jour ou suppression ;
 *  - base : des triggers PostgreSQL rejettent UPDATE, DELETE et TRUNCATE,
 *    même en SQL direct. En production, le rôle d'exécution n'a en plus
 *    que les droits SELECT et INSERT sur cette table (voir deploy/).
 *
 * L'horodatage vient du serveur de base de données (DEFAULT now()),
 * jamais du navigateur ni de l'application.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal', function (Blueprint $table) {
            $table->id();
            $table->timestampTz('created_at')->useCurrent();
            $table->foreignId('acteur_id')->nullable()->constrained('users');
            $table->string('acteur_nom');
            $table->string('action', 60)->index();
            $table->text('detail')->nullable();
            // Clé étrangère vers materiels ajoutée à l'étape « matériel ».
            $table->unsignedBigInteger('materiel_id')->nullable()->index();
            $table->string('materiel_designation')->nullable();
            $table->string('materiel_code')->nullable();
            $table->string('centre_nom')->nullable();
            // Responsable concerné AU MOMENT de l'événement (copie, pas une jointure).
            $table->foreignId('responsable_id')->nullable()->constrained('users');
            $table->string('responsable_nom')->nullable();
            $table->boolean('alerte')->default(false);
            $table->jsonb('donnees')->nullable();
            $table->string('ip', 45)->nullable();

            $table->index('created_at');
            $table->index('responsable_id');
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION journal_ajout_seul() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Le journal est en ajout seul : % interdit', TG_OP
                    USING ERRCODE = 'insufficient_privilege';
            END;
            $$ LANGUAGE plpgsql;

            -- L'horodatage est toujours celui du serveur, quelle que soit la valeur fournie.
            CREATE OR REPLACE FUNCTION journal_horodatage_serveur() RETURNS trigger AS $$
            BEGIN
                NEW.created_at := now();
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER journal_horodatage
                BEFORE INSERT ON journal
                FOR EACH ROW EXECUTE FUNCTION journal_horodatage_serveur();

            CREATE TRIGGER journal_pas_de_modification
                BEFORE UPDATE OR DELETE ON journal
                FOR EACH ROW EXECUTE FUNCTION journal_ajout_seul();

            CREATE TRIGGER journal_pas_de_truncate
                BEFORE TRUNCATE ON journal
                FOR EACH STATEMENT EXECUTE FUNCTION journal_ajout_seul();
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('journal');
        DB::unprepared('DROP FUNCTION IF EXISTS journal_ajout_seul(); DROP FUNCTION IF EXISTS journal_horodatage_serveur();');
    }
};
