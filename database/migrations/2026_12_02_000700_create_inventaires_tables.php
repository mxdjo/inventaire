<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Inventaires et lignes d'inventaire.
 *
 * Gel à la clôture (irréversible) : un inventaire clos et ses lignes ne
 * peuvent plus être modifiés ni supprimés. C'est vérifié par l'application
 * ET par des triggers PostgreSQL, même en SQL direct.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaires', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            // null = tous les centres.
            $table->foreignId('centre_id')->nullable()->constrained('centres');
            $table->date('echeance')->nullable();
            $table->string('statut', 10)->default('ouvert');
            $table->boolean('separation_des_taches')->default(true);
            $table->foreignId('ouvert_par')->constrained('users');
            $table->timestampTz('ouvert_at')->useCurrent();
            $table->foreignId('cloture_par')->nullable()->constrained('users');
            $table->timestampTz('cloture_at')->nullable();
            $table->unsignedInteger('nb_articles')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE inventaires ADD CONSTRAINT inventaires_statut_check CHECK (statut IN ('ouvert', 'clos'))");
        // Un seul inventaire ouvert à la fois.
        DB::statement("CREATE UNIQUE INDEX inventaires_un_seul_ouvert ON inventaires ((true)) WHERE statut = 'ouvert'");

        Schema::create('inventaire_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventaire_id')->constrained('inventaires');
            $table->foreignId('materiel_id')->constrained('materiels');

            // Justification du responsable.
            $table->string('justification_statut', 20)->nullable();
            $table->text('justification_commentaire')->nullable();
            $table->foreignId('justifie_par')->nullable()->constrained('users');
            $table->timestampTz('justifie_at')->nullable();

            // Vérification par l'équipe.
            $table->string('verification_statut', 20)->nullable();
            $table->string('verification_etat', 20)->nullable();
            $table->text('verification_commentaire')->nullable();
            $table->foreignId('verifie_par')->nullable()->constrained('users');
            $table->timestampTz('verifie_at')->nullable();

            // Copie figée de l'article, écrite à la clôture.
            $table->string('fige_code')->nullable();
            $table->string('fige_centre')->nullable();
            $table->string('fige_type', 20)->nullable();
            $table->string('fige_designation')->nullable();
            $table->string('fige_emplacement')->nullable();
            $table->foreignId('fige_responsable_id')->nullable()->constrained('users');
            $table->string('fige_responsable_nom')->nullable();
            $table->unsignedInteger('fige_quantite')->nullable();
            $table->string('fige_etat', 20)->nullable();
            $table->text('fige_observations')->nullable();
            $table->date('fige_date_acquisition')->nullable();
            $table->boolean('fige_supprime')->default(false);
            $table->timestampTz('fige_at')->nullable();

            $table->timestampsTz();
            $table->unique(['inventaire_id', 'materiel_id']);
            $table->index('materiel_id');
        });

        DB::statement("ALTER TABLE inventaire_lignes ADD CONSTRAINT lignes_justif_check CHECK (justification_statut IN ('present', 'absent', 'endommage'))");
        DB::statement("ALTER TABLE inventaire_lignes ADD CONSTRAINT lignes_verif_check CHECK (verification_statut IN ('present', 'absent', 'endommage'))");
        DB::statement("ALTER TABLE inventaire_lignes ADD CONSTRAINT lignes_verif_etat_check CHECK (verification_etat IN ('bon', 'pas_bon'))");
        // Écart : la justification du responsable diffère de la vérification de l'équipe.
        DB::statement('ALTER TABLE inventaire_lignes ADD COLUMN ecart boolean GENERATED ALWAYS AS (
            justification_statut IS NOT NULL AND verification_statut IS NOT NULL AND justification_statut <> verification_statut
        ) STORED');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION inventaire_clos_immuable() RETURNS trigger AS $$
            BEGIN
                IF OLD.statut = 'clos' THEN
                    RAISE EXCEPTION 'Inventaire clos : % interdit (gel irréversible)', TG_OP
                        USING ERRCODE = 'insufficient_privilege';
                END IF;
                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER inventaires_gel
                BEFORE UPDATE OR DELETE ON inventaires
                FOR EACH ROW EXECUTE FUNCTION inventaire_clos_immuable();

            CREATE OR REPLACE FUNCTION inventaire_ligne_gelee() RETURNS trigger AS $$
            DECLARE
                ids bigint[];
            BEGIN
                IF TG_OP = 'INSERT' THEN
                    ids := ARRAY[NEW.inventaire_id];
                ELSIF TG_OP = 'UPDATE' THEN
                    ids := ARRAY[OLD.inventaire_id, NEW.inventaire_id];
                ELSE
                    ids := ARRAY[OLD.inventaire_id];
                END IF;
                IF EXISTS (SELECT 1 FROM inventaires WHERE id = ANY(ids) AND statut = 'clos') THEN
                    RAISE EXCEPTION 'Ligne d’un inventaire clos : % interdit (gel irréversible)', TG_OP
                        USING ERRCODE = 'insufficient_privilege';
                END IF;
                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER inventaire_lignes_gel
                BEFORE INSERT OR UPDATE OR DELETE ON inventaire_lignes
                FOR EACH ROW EXECUTE FUNCTION inventaire_ligne_gelee();
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaire_lignes');
        Schema::dropIfExists('inventaires');
        DB::unprepared('DROP FUNCTION IF EXISTS inventaire_ligne_gelee(); DROP FUNCTION IF EXISTS inventaire_clos_immuable();');
    }
};
