<?php

use App\Services\Codes\Abreviation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Codification des actifs (fiche de procédure ECK Côte d'Ivoire) :
 *  - catégories et sous-catégories, chacune avec un code de 3 lettres ;
 *  - code de 3 lettres pour chaque emplacement (unique dans son centre) ;
 *  - référence (n° de série, modèle) et anciens codes (après un changement de centre).
 * Les codes déjà attribués sont effacés : ils seront recalculés au nouveau format.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120)->unique();
            $table->string('code', 3)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampsTz();
        });

        Schema::create('sous_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120)->unique();
            $table->string('code', 3)->unique();
            // Catégorie proposée par défaut à la saisie (modifiable).
            $table->foreignId('categorie_id')->nullable()->constrained('categories');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_code_check CHECK (code ~ '^[A-Z0-9]{3}$')");
        DB::statement("ALTER TABLE sous_categories ADD CONSTRAINT sous_categories_code_check CHECK (code ~ '^[A-Z0-9]{3}$')");

        Schema::table('materiels', function (Blueprint $table) {
            $table->foreignId('categorie_id')->nullable()->after('type')->constrained('categories');
            $table->foreignId('sous_categorie_id')->nullable()->after('categorie_id')->constrained('sous_categories');
            $table->string('reference', 120)->nullable()->after('designation');
            // Codes précédents, si l'article a changé de centre (jamais réutilisés).
            $table->jsonb('anciens_codes')->nullable()->after('code');
        });

        Schema::table('emplacements', function (Blueprint $table) {
            $table->string('code', 3)->nullable()->after('nom');
        });
        // Code proposé pour chaque emplacement existant, unique dans son centre.
        $pris = [];
        foreach (DB::table('emplacements')->orderBy('id')->get() as $e) {
            $code = Abreviation::proposer($e->nom, $pris[$e->centre_id] ?? []);
            $pris[$e->centre_id][] = $code;
            DB::table('emplacements')->where('id', $e->id)->update(['code' => $code]);
        }
        Schema::table('emplacements', function (Blueprint $table) {
            $table->string('code', 3)->nullable(false)->change();
            $table->unique(['centre_id', 'code']);
        });
        DB::statement("ALTER TABLE emplacements ADD CONSTRAINT emplacements_code_check CHECK (code ~ '^[A-Z0-9]{3}$')");

        // Ancien format abandonné : aucun article n'est encore étiqueté en production.
        DB::table('materiels')->update(['code' => null]);
        DB::table('code_compteurs')->delete();
    }

    public function down(): void
    {
        Schema::table('emplacements', function (Blueprint $table) {
            $table->dropUnique(['centre_id', 'code']);
            $table->dropColumn('code');
        });
        Schema::table('materiels', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sous_categorie_id');
            $table->dropConstrainedForeignId('categorie_id');
            $table->dropColumn(['reference', 'anciens_codes']);
        });
        Schema::dropIfExists('sous_categories');
        Schema::dropIfExists('categories');
    }
};
