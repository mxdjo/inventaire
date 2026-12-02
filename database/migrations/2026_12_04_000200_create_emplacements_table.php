<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Emplacements (salles, bureaux, cour…) propres à chaque centre.
 * Les emplacements saisis jusqu'ici en texte libre sont convertis en
 * emplacements de leur centre, puis rattachés à chaque article.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emplacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres');
            $table->string('nom', 150);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampsTz();
            $table->unique(['centre_id', 'nom']);
        });

        Schema::table('materiels', function (Blueprint $table) {
            $table->foreignId('emplacement_id')->nullable()->after('designation')->constrained('emplacements');
        });

        // Conversion du texte libre (sans doublon par centre, espaces normalisés).
        DB::statement(<<<'SQL'
            INSERT INTO emplacements (centre_id, nom, created_at, updated_at)
            SELECT DISTINCT centre_id, btrim(regexp_replace(emplacement, '\s+', ' ', 'g')), now(), now()
            FROM materiels
            WHERE btrim(coalesce(emplacement, '')) <> ''
            ON CONFLICT (centre_id, nom) DO NOTHING
        SQL);
        DB::statement(<<<'SQL'
            UPDATE materiels m SET emplacement_id = e.id
            FROM emplacements e
            WHERE e.centre_id = m.centre_id AND e.nom = btrim(regexp_replace(m.emplacement, '\s+', ' ', 'g'))
        SQL);

        Schema::table('materiels', fn (Blueprint $table) => $table->dropColumn('emplacement'));
    }

    public function down(): void
    {
        Schema::table('materiels', fn (Blueprint $table) => $table->string('emplacement')->default(''));
        DB::statement('UPDATE materiels m SET emplacement = e.nom FROM emplacements e WHERE e.id = m.emplacement_id');
        Schema::table('materiels', fn (Blueprint $table) => $table->dropConstrainedForeignId('emplacement_id'));
        Schema::dropIfExists('emplacements');
    }
};
