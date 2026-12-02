<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materiel_id')->constrained('materiels');
            $table->foreignId('expediteur_id')->constrained('users');
            $table->foreignId('destinataire_id')->constrained('users');
            $table->text('motif')->nullable();
            $table->string('statut', 20)->default('en_attente');
            $table->foreignId('demande_par')->constrained('users');
            $table->timestampTz('demande_at')->useCurrent();
            $table->foreignId('repondu_par')->nullable()->constrained('users');
            $table->timestampTz('repondu_at')->nullable();
            $table->text('commentaire_reponse')->nullable();
            $table->string('raison_invalidite')->nullable();
            $table->timestampsTz();

            $table->index('statut');
            $table->index('expediteur_id');
            $table->index('destinataire_id');
        });

        DB::statement("ALTER TABLE transferts ADD CONSTRAINT transferts_statut_check CHECK (statut IN ('en_attente', 'accepte', 'refuse', 'annule', 'invalide'))");
        DB::statement('ALTER TABLE transferts ADD CONSTRAINT transferts_destinataire_check CHECK (destinataire_id <> expediteur_id)');
        // Un seul transfert en attente par article, garanti par la base.
        DB::statement("CREATE UNIQUE INDEX transferts_un_seul_en_attente ON transferts (materiel_id) WHERE statut = 'en_attente'");

        Schema::table('affectations', function (Blueprint $table) {
            $table->foreign('transfert_id')->references('id')->on('transferts');
        });
    }

    public function down(): void
    {
        Schema::table('affectations', fn (Blueprint $table) => $table->dropForeign(['transfert_id']));
        Schema::dropIfExists('transferts');
    }
};
