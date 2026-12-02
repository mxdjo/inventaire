<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materiels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres');
            $table->string('type', 20);
            $table->string('designation');
            $table->string('emplacement');
            // Responsable actuel ; l'historique est dans la table affectations.
            $table->foreignId('responsable_id')->nullable()->constrained('users');
            $table->unsignedInteger('quantite')->default(1);
            $table->string('etat', 20)->default('bon');
            $table->text('observations')->nullable();
            $table->date('date_acquisition')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('code', 40)->nullable()->unique();
            $table->foreignId('enregistre_par')->constrained('users');
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['centre_id', 'type']);
            $table->index('responsable_id');
        });

        DB::statement("ALTER TABLE materiels ADD CONSTRAINT materiels_type_check CHECK (type IN ('mobilier', 'immobilier'))");
        DB::statement("ALTER TABLE materiels ADD CONSTRAINT materiels_etat_check CHECK (etat IN ('bon', 'pas_bon'))");
        DB::statement('ALTER TABLE materiels ADD CONSTRAINT materiels_quantite_check CHECK (quantite >= 1)');

        Schema::table('journal', function (Blueprint $table) {
            $table->foreign('materiel_id')->references('id')->on('materiels');
        });
    }

    public function down(): void
    {
        Schema::table('journal', fn (Blueprint $table) => $table->dropForeign(['materiel_id']));
        Schema::dropIfExists('materiels');
    }
};
