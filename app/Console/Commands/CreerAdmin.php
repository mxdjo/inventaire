<?php

namespace App\Console\Commands;

use App\Enums\ActionJournal;
use App\Enums\Role;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Crée un administrateur. C'est le seul moyen de créer le premier compte :
 * l'application ne contient aucun compte par défaut.
 */
class CreerAdmin extends Command
{
    protected $signature = 'eck:creer-admin
        {--nom= : Nom complet}
        {--identifiant= : Identifiant de connexion}';

    protected $description = 'Crée un compte administrateur (mot de passe saisi de manière masquée)';

    public function handle(Journal $journal): int
    {
        $nom = $this->option('nom') ?: text('Nom complet', required: true);
        $identifiant = $this->option('identifiant') ?: text('Identifiant de connexion', required: true);
        $motDePasse = password('Mot de passe (10 caractères minimum, lettres et chiffres)', required: true);
        $confirmation = password('Confirmez le mot de passe', required: true);

        $validator = Validator::make([
            'nom' => $nom,
            'identifiant' => mb_strtolower(trim($identifiant)),
            'password' => $motDePasse,
            'password_confirmation' => $confirmation,
        ], [
            'nom' => ['required', 'string', 'max:255'],
            'identifiant' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', 'unique:users,identifiant'],
            'password' => ['required', Password::default(), 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $erreur) {
                $this->error($erreur);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($nom, $identifiant, $motDePasse, $journal) {
            $admin = User::create([
                'name' => $nom,
                'identifiant' => $identifiant,
                'password' => $motDePasse,
                'role' => Role::Admin,
                'actif' => true,
                // Le mot de passe vient d'être choisi par l'administrateur lui-même.
                'doit_changer_mot_de_passe' => false,
            ]);

            $journal->enregistrer(
                ActionJournal::CompteCree,
                "{$admin->name} ({$admin->identifiant}) · rôle administrateur · via la ligne de commande",
            );
        });

        $this->info('Administrateur créé.');

        return self::SUCCESS;
    }
}
