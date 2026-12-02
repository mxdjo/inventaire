<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Enums\Role;
use App\Exceptions\RegleMetierException;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Gestion des comptes utilisateurs (réservée aux administrateurs).
 *
 * Les mots de passe provisoires sont générés ici et affichés une seule fois
 * à l'administrateur ; l'utilisateur devra les changer à sa première connexion.
 */
class Comptes
{
    public function __construct(private Journal $journal) {}

    /**
     * @param  array<string, mixed>  $donnees
     * @return array{0: User, 1: string} Le compte créé et son mot de passe provisoire.
     */
    public function creer(User $acteur, array $donnees): array
    {
        Gate::forUser($acteur)->authorize('create', User::class);

        $donnees['identifiant'] = mb_strtolower(trim($donnees['identifiant'] ?? ''));
        Validator::make($donnees, [
            'name' => ['required', 'string', 'max:255'],
            'identifiant' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'identifiant')],
            'role' => ['required', Rule::enum(Role::class)],
        ], [
            'identifiant.regex' => 'L’identifiant ne peut contenir que des lettres minuscules sans accent, des chiffres, des points, tirets ou soulignés.',
            'identifiant.unique' => 'Cet identifiant existe déjà.',
        ])->validate();

        $provisoire = $this->motDePasseProvisoire();

        $user = DB::transaction(function () use ($acteur, $donnees, $provisoire) {
            $user = User::create([
                'name' => trim($donnees['name']),
                'identifiant' => $donnees['identifiant'],
                'role' => $donnees['role'],
                'password' => $provisoire,
                'actif' => true,
                'doit_changer_mot_de_passe' => true,
                'created_by' => $acteur->id,
            ]);

            $this->journal->enregistrer(
                ActionJournal::CompteCree,
                "{$user->name} ({$user->identifiant}) · rôle ".mb_strtolower($user->role->libelle()),
                acteur: $acteur,
            );

            return $user;
        });

        return [$user->refresh(), $provisoire];
    }

    public function changerRole(User $acteur, User $cible, Role $role): void
    {
        Gate::forUser($acteur)->authorize('update', $cible);

        if ($cible->role === $role) {
            return;
        }
        if ($acteur->id === $cible->id) {
            throw new RegleMetierException('Vous ne pouvez pas changer votre propre rôle.');
        }

        DB::transaction(function () use ($acteur, $cible, $role) {
            $ancien = $cible->role;
            $cible->update(['role' => $role]);
            $this->journal->enregistrer(
                ActionJournal::CompteModifie,
                "{$cible->name} : rôle {$ancien->libelle()} → {$role->libelle()}",
                acteur: $acteur,
                donnees: ['role' => ['avant' => $ancien->value, 'apres' => $role->value]],
            );
        });
    }

    public function desactiver(User $acteur, User $cible): void
    {
        Gate::forUser($acteur)->authorize('delete', $cible);

        DB::transaction(function () use ($acteur, $cible) {
            $cible->update(['actif' => false]);
            $this->journal->enregistrer(ActionJournal::CompteDesactive, "{$cible->name} ({$cible->identifiant})", acteur: $acteur);
        });
    }

    public function reactiver(User $acteur, User $cible): void
    {
        Gate::forUser($acteur)->authorize('update', $cible);

        DB::transaction(function () use ($acteur, $cible) {
            $cible->update(['actif' => true]);
            $this->journal->enregistrer(ActionJournal::CompteReactive, "{$cible->name} ({$cible->identifiant})", acteur: $acteur);
        });
    }

    /**
     * Suppression logique. Refusée tant que la personne est responsable de
     * matériel ou impliquée dans un transfert en attente : il faut d'abord
     * réaffecter ce matériel.
     */
    public function supprimer(User $acteur, User $cible): void
    {
        Gate::forUser($acteur)->authorize('delete', $cible);

        DB::transaction(function () use ($acteur, $cible) {
            if (Schema::hasTable('materiels') && DB::table('materiels')->whereNull('deleted_at')->where('responsable_id', $cible->id)->exists()) {
                throw new RegleMetierException("{$cible->name} est encore responsable de matériel : réaffectez-le avant de supprimer le compte.");
            }
            if (Schema::hasTable('transferts') && DB::table('transferts')->where('statut', 'en_attente')
                ->where(fn ($q) => $q->where('expediteur_id', $cible->id)->orWhere('destinataire_id', $cible->id))->exists()) {
                throw new RegleMetierException("{$cible->name} a des transferts en attente : ils doivent être traités avant la suppression.");
            }

            $cible->update(['actif' => false]);
            $cible->delete();
            $this->journal->enregistrer(ActionJournal::CompteSupprime, "{$cible->name} ({$cible->identifiant})", acteur: $acteur);
        });
    }

    /** @return string Le nouveau mot de passe provisoire. */
    public function reinitialiserMotDePasse(User $acteur, User $cible): string
    {
        Gate::forUser($acteur)->authorize('update', $cible);

        $provisoire = $this->motDePasseProvisoire();

        DB::transaction(function () use ($acteur, $cible, $provisoire) {
            $cible->forceFill(['password' => $provisoire, 'doit_changer_mot_de_passe' => true])->save();
            $this->journal->enregistrer(ActionJournal::MotDePasseReinitialise, "{$cible->name} ({$cible->identifiant})", acteur: $acteur);
        });

        return $provisoire;
    }

    /** 12 caractères lisibles (lettres et chiffres), sans caractères ambigus. */
    private function motDePasseProvisoire(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
        $chiffres = '23456789';
        $tous = $alphabet.$chiffres;

        $mdp = $alphabet[random_int(0, strlen($alphabet) - 1)].$chiffres[random_int(0, strlen($chiffres) - 1)];
        for ($i = 0; $i < 10; $i++) {
            $mdp .= $tous[random_int(0, strlen($tous) - 1)];
        }

        return str_shuffle($mdp);
    }
}
