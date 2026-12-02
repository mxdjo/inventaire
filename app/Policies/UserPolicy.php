<?php

namespace App\Policies;

use App\Models\User;

/** Seuls les administrateurs gèrent les comptes. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estAdmin();
    }

    public function create(User $user): bool
    {
        return $user->estAdmin();
    }

    public function update(User $user, User $cible): bool
    {
        return $user->estAdmin();
    }

    /** Un administrateur ne peut pas désactiver ni supprimer son propre compte. */
    public function delete(User $user, User $cible): bool
    {
        return $user->estAdmin() && $user->id !== $cible->id;
    }
}
