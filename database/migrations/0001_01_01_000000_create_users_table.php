<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Identifiant de connexion, toujours stocké en minuscules (voir User::identifiant()).
            $table->string('identifiant', 60)->unique();
            $table->string('password');
            $table->string('role', 20)->default('responsable');
            $table->boolean('actif')->default(true);
            $table->boolean('doit_changer_mot_de_passe')->default(true);
            $table->timestampTz('derniere_connexion_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->rememberToken();
            $table->timestampsTz();
            // Suppression logique : l'historique (journal, affectations, inventaires) garde ses références.
            $table->softDeletesTz();
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'responsable'))");

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
