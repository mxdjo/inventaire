<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Enums\Fonction;
use App\Enums\Role;
use App\Exceptions\RegleMetierException;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Gestion des comptes utilisateurs : par les administrateurs, et pour leurs membres
 * par les responsables de coordination et les directeurs locaux.
 *
 * Les mots de passe provisoires sont générés ici et affichés une seule fois
 * à l'administrateur ; l'utilisateur devra les changer à sa première connexion.
 */
class Comptes
{
    public function __construct(private Journal $journal) {}

    /**
     * Création d'un compte par un administrateur.
     *
     * @param  array<string, mixed>  $donnees  name, identifiant, role, et pour un utilisateur :
     *                                         fonction + coordination_id ou centre_id
     * @return array{0: User, 1: string} Le compte créé et son mot de passe provisoire.
     */
    public function creer(User $acteur, array $donnees): array
    {
        Gate::forUser($acteur)->authorize('create', User::class);
        if (! $acteur->estAdmin()) {
            throw new AuthorizationException;
        }

        $donnees = $this->validerIdentite($donnees, [
            'role' => ['required', Rule::enum(Role::class)],
            'fonction' => ['nullable', 'required_if:role,responsable', Rule::enum(Fonction::class)],
            'coordination_id' => ['nullable', 'integer', Rule::exists('coordinations', 'id')],
            'centre_id' => ['nullable', 'integer', Rule::exists('centres', 'id')],
        ]);

        $estAdmin = $donnees['role'] === Role::Admin->value;
        $rattachement = $estAdmin
            ? ['fonction' => null, 'coordination_id' => null, 'centre_id' => null]
            : $this->rattachementValide(Fonction::from($donnees['fonction']), $donnees['coordination_id'] ?? null, $donnees['centre_id'] ?? null);

        return $this->enregistrer($acteur, $donnees + ['role' => $donnees['role']], $rattachement);
    }

    /**
     * Création d'un membre par un responsable de coordination ou un directeur local,
     * rattaché à la même coordination (ou au même centre) que lui. Limite : User::MAX_MEMBRES
     * comptes non supprimés par créateur.
     *
     * @param  array<string, mixed>  $donnees  name, identifiant
     * @return array{0: User, 1: string}
     */
    public function creerMembre(User $acteur, array $donnees): array
    {
        if (! $acteur->peutGererMembres()) {
            throw new AuthorizationException;
        }
        $donnees = $this->validerIdentite($donnees);

        return DB::transaction(function () use ($acteur, $donnees) {
            // Verrou sur le créateur : deux créations simultanées ne dépassent pas la limite.
            User::whereKey($acteur->id)->lockForUpdate()->first();
            if ($acteur->membresCrees()->count() >= User::MAX_MEMBRES) {
                throw new RegleMetierException('Vous avez atteint la limite de '.User::MAX_MEMBRES.' comptes. Supprimez un compte inutilisé pour en créer un autre.');
            }

            return $this->enregistrer($acteur, $donnees + ['role' => Role::Responsable->value], [
                'fonction' => Fonction::Membre,
                'coordination_id' => $acteur->coordination_id,
                'centre_id' => $acteur->coordination_id ? null : $acteur->centre_id,
            ]);
        });
    }

    public function changerRole(User $acteur, User $cible, Role $role): void
    {
        Gate::forUser($acteur)->authorize('changerRole', $cible);

        if ($cible->role === $role) {
            return;
        }
        if ($acteur->id === $cible->id) {
            throw new RegleMetierException('Vous ne pouvez pas changer votre propre rôle.');
        }

        DB::transaction(function () use ($acteur, $cible, $role) {
            $ancien = $cible->role;
            $cible->update(['role' => $role] + ($role === Role::Admin ? ['coordination_id' => null, 'centre_id' => null, 'fonction' => null] : []));
            $this->journal->enregistrer(
                ActionJournal::CompteModifie,
                "{$cible->name} : rôle {$ancien->libelle()} → {$role->libelle()}",
                acteur: $acteur,
                donnees: ['role' => ['avant' => $ancien->value, 'apres' => $role->value]],
            );
        });
    }

    /** Fonction et rattachement (coordination ou centre) d'un utilisateur. Administrateur uniquement. */
    public function changerRattachement(User $acteur, User $cible, Fonction $fonction, ?int $coordinationId, ?int $centreId): void
    {
        Gate::forUser($acteur)->authorize('changerRole', $cible);

        if ($cible->estAdmin()) {
            throw new RegleMetierException('Un administrateur n’est rattaché à aucune coordination ni à aucun centre.');
        }
        $rattachement = $this->rattachementValide($fonction, $coordinationId, $centreId);

        DB::transaction(function () use ($acteur, $cible, $rattachement) {
            $avant = $cible->load('coordination', 'centre')->rattachement();
            $cible->update($rattachement);
            $apres = $cible->load('coordination', 'centre')->rattachement();
            if ($avant !== $apres) {
                $this->journal->enregistrer(ActionJournal::CompteModifie, "{$cible->name} : {$avant} → {$apres}", acteur: $acteur);
            }
        });
    }

    /**
     * Cohérence fonction / rattachement :
     *  responsable, adjoint → une coordination ; directeur local → un centre ;
     *  membre → une coordination ou un centre. Jamais les deux.
     *
     * @return array{fonction: Fonction, coordination_id: int|null, centre_id: int|null}
     */
    private function rattachementValide(Fonction $fonction, mixed $coordinationId, mixed $centreId): array
    {
        $coordinationId = $coordinationId ? (int) $coordinationId : null;
        $centreId = $centreId ? (int) $centreId : null;

        $erreur = match ($fonction->rattachement()) {
            'coordination' => $coordinationId === null ? 'Choisissez la coordination.' : null,
            'centre' => $centreId === null ? 'Choisissez le centre du directeur local.' : null,
            default => ($coordinationId === null) === ($centreId === null) ? 'Rattachez le membre à une coordination ou à un centre (un seul).' : null,
        };
        if ($erreur) {
            throw ValidationException::withMessages(['rattachement' => $erreur]);
        }

        return [
            'fonction' => $fonction,
            'coordination_id' => $fonction->rattachement() === 'centre' ? null : $coordinationId,
            'centre_id' => $fonction->rattachement() === 'coordination' ? null : $centreId,
        ];
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @param  array<string, mixed>  $reglesSupplementaires
     * @return array<string, mixed>
     */
    private function validerIdentite(array $donnees, array $reglesSupplementaires = []): array
    {
        $donnees['identifiant'] = mb_strtolower(trim((string) ($donnees['identifiant'] ?? '')));
        $donnees['name'] = trim((string) ($donnees['name'] ?? ''));

        return Validator::make($donnees, [
            'name' => ['required', 'string', 'max:255'],
            'identifiant' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'identifiant')],
            ...$reglesSupplementaires,
        ], [
            'fonction.required_if' => 'Choisissez la fonction de cet utilisateur.',
            'identifiant.regex' => 'L’identifiant ne peut contenir que des lettres minuscules sans accent, des chiffres, des points, tirets ou soulignés.',
            'identifiant.unique' => 'Cet identifiant existe déjà.',
        ])->validate() + $donnees;
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @param  array<string, mixed>  $rattachement
     * @return array{0: User, 1: string}
     */
    private function enregistrer(User $acteur, array $donnees, array $rattachement): array
    {
        $provisoire = $this->motDePasseProvisoire();

        $user = DB::transaction(function () use ($acteur, $donnees, $rattachement, $provisoire) {
            $user = User::create([
                'name' => $donnees['name'],
                'identifiant' => $donnees['identifiant'],
                'role' => $donnees['role'],
                ...$rattachement,
                'password' => $provisoire,
                'actif' => true,
                'doit_changer_mot_de_passe' => true,
                'created_by' => $acteur->id,
            ]);

            $user->load('coordination', 'centre');
            $this->journal->enregistrer(
                ActionJournal::CompteCree,
                "{$user->name} ({$user->identifiant}) · ".mb_strtolower($user->role->libelle()).($user->rattachement() ? ' · '.$user->rattachement() : ''),
                acteur: $acteur,
            );

            return $user;
        });

        return [$user->refresh(), $provisoire];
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
