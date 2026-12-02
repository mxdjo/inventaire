<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Enums\FonctionCoordination;
use App\Enums\Role;
use App\Exceptions\RegleMetierException;
use App\Models\Coordination;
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
            // Un utilisateur appartient à une coordination, avec une fonction ; pas un administrateur.
            'coordination_id' => ['nullable', 'required_if:role,responsable', 'integer', Rule::exists('coordinations', 'id')],
            'fonction' => ['nullable', 'required_if:role,responsable', Rule::enum(FonctionCoordination::class)],
        ], [
            'coordination_id.required_if' => 'Choisissez la coordination de cet utilisateur.',
            'fonction.required_if' => 'Choisissez sa fonction dans la coordination.',
            'identifiant.regex' => 'L’identifiant ne peut contenir que des lettres minuscules sans accent, des chiffres, des points, tirets ou soulignés.',
            'identifiant.unique' => 'Cet identifiant existe déjà.',
        ])->validate();

        $provisoire = $this->motDePasseProvisoire();

        $user = DB::transaction(function () use ($acteur, $donnees, $provisoire) {
            $user = User::create([
                'name' => trim($donnees['name']),
                'identifiant' => $donnees['identifiant'],
                'role' => $donnees['role'],
                'coordination_id' => $donnees['role'] === Role::Admin->value ? null : ($donnees['coordination_id'] ?? null),
                'fonction' => $donnees['role'] === Role::Admin->value ? null : ($donnees['fonction'] ?? null),
                'password' => $provisoire,
                'actif' => true,
                'doit_changer_mot_de_passe' => true,
                'created_by' => $acteur->id,
            ]);

            $user->load('coordination');
            $this->journal->enregistrer(
                ActionJournal::CompteCree,
                "{$user->name} ({$user->identifiant}) · ".mb_strtolower($user->role->libelle()).($user->rattachement() ? ' · '.$user->rattachement() : ''),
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
            $cible->update(['role' => $role] + ($role === Role::Admin ? ['coordination_id' => null, 'fonction' => null] : []));
            $this->journal->enregistrer(
                ActionJournal::CompteModifie,
                "{$cible->name} : rôle {$ancien->libelle()} → {$role->libelle()}",
                acteur: $acteur,
                donnees: ['role' => ['avant' => $ancien->value, 'apres' => $role->value]],
            );
        });
    }

    /** Coordination et fonction d'un utilisateur (non administrateur). */
    public function changerRattachement(User $acteur, User $cible, ?int $coordinationId, ?FonctionCoordination $fonction): void
    {
        Gate::forUser($acteur)->authorize('update', $cible);

        if ($cible->estAdmin()) {
            throw new RegleMetierException('Un administrateur n’est rattaché à aucune coordination.');
        }
        if ($coordinationId === null || $fonction === null) {
            throw new RegleMetierException('Un utilisateur doit avoir une coordination et une fonction.');
        }

        DB::transaction(function () use ($acteur, $cible, $coordinationId, $fonction) {
            $avant = $cible->load('coordination')->rattachement();
            $cible->update(['coordination_id' => Coordination::findOrFail($coordinationId)->id, 'fonction' => $fonction]);
            $apres = $cible->load('coordination')->rattachement();
            if ($avant !== $apres) {
                $this->journal->enregistrer(ActionJournal::CompteModifie, "{$cible->name} : {$avant} → {$apres}", acteur: $acteur);
            }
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
