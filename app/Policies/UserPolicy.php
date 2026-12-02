<?php

namespace App\Policies;

use App\Enums\Fonction;
use App\Models\User;

/**
 * Comptes : les administrateurs gèrent tout. Un responsable de coordination ou un
 * directeur local gère uniquement les membres qu'il a lui-même créés.
 */
class UserPolicy
{
    /** Écran « Utilisateurs » complet. */
    public function viewAny(User $user): bool
    {
        return $user->estAdmin();
    }

    public function create(User $user): bool
    {
        return $user->estAdmin() || $user->peutGererMembres();
    }

    /** Réinitialiser le mot de passe, réactiver. */
    public function update(User $user, User $cible): bool
    {
        return $user->estAdmin() || $this->estSonMembre($user, $cible);
    }

    /** Un compte ne peut pas se désactiver ni se supprimer lui-même. */
    public function delete(User $user, User $cible): bool
    {
        return $user->id !== $cible->id && ($user->estAdmin() || $this->estSonMembre($user, $cible));
    }

    /** Rôle, fonction et rattachement : administrateurs uniquement. */
    public function changerRole(User $user, User $cible): bool
    {
        return $user->estAdmin();
    }

    private function estSonMembre(User $user, User $cible): bool
    {
        return $user->peutGererMembres() && $cible->created_by === $user->id && $cible->fonction === Fonction::Membre;
    }
}
