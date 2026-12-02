<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des affectations (qui a eu l'article, quand, par qui).
 * En ajout seul, comme le journal : il sert aussi à la séparation des tâches.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materiel_id')->constrained('materiels');
            $table->foreignId('de_user_id')->nullable()->constrained('users');
            $table->foreignId('a_user_id')->nullable()->constrained('users');
            $table->foreignId('effectue_par')->constrained('users');
            $table->string('origine', 20);
            $table->unsignedBigInteger('transfert_id')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('materiel_id');
            $table->index('effectue_par');
        });

        DB::statement("ALTER TABLE affectations ADD CONSTRAINT affectations_origine_check CHECK (origine IN ('creation', 'manuelle', 'transfert'))");

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION interdire_modification() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Table % en ajout seul : % interdit', TG_TABLE_NAME, TG_OP
                    USING ERRCODE = 'insufficient_privilege';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER affectations_ajout_seul
                BEFORE UPDATE OR DELETE ON affectations
                FOR EACH ROW EXECUTE FUNCTION interdire_modification();
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('affectations');
        DB::unprepared('DROP FUNCTION IF EXISTS interdire_modification()');
    }
};
