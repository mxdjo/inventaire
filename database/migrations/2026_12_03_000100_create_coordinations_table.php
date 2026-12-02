<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Coordinations : chaque utilisateur (non administrateur) appartient à une
 * coordination, avec une fonction (responsable, adjoint ou membre). La
 * fonction est informative : tous ont les mêmes droits d'utilisateur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coordinations', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->unique();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampsTz();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('coordination_id')->nullable()->after('role')->constrained('coordinations');
            $table->string('fonction', 20)->nullable()->after('coordination_id');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_fonction_check CHECK (fonction IN ('responsable', 'adjoint', 'membre'))");
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coordination_id');
            $table->dropColumn('fonction');
        });
        Schema::dropIfExists('coordinations');
    }
};
