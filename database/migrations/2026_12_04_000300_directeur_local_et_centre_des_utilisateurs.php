<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Directeur local (rattaché à un centre) et membres rattachés à un centre.
 * Un utilisateur est rattaché à une coordination OU à un centre, jamais aux deux.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('centre_id')->nullable()->after('coordination_id')->constrained('centres');
        });

        DB::statement('ALTER TABLE users DROP CONSTRAINT users_fonction_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_fonction_check CHECK (fonction IN ('responsable', 'adjoint', 'membre', 'directeur_local'))");
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_un_seul_rattachement CHECK (coordination_id IS NULL OR centre_id IS NULL)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_un_seul_rattachement');
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_fonction_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_fonction_check CHECK (fonction IN ('responsable', 'adjoint', 'membre'))");
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('centre_id'));
    }
};
