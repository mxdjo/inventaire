<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un compteur par portée (ex. « centre:3|type:mobilier »), incrémenté atomiquement.
        Schema::create('code_compteurs', function (Blueprint $table) {
            $table->id();
            $table->string('cle')->unique();
            $table->unsignedInteger('dernier_numero')->default(0);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('code_compteurs');
    }
};
