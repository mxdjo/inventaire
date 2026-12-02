<?php

namespace App\Policies;

use App\Models\Inventaire;
use App\Models\User;

/** Ouverture, vérification, clôture et rapports : administrateurs. */
class InventairePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estAdmin();
    }

    public function view(User $user, Inventaire $inventaire): bool
    {
        return $user->estAdmin();
    }

    public function create(User $user): bool
    {
        return $user->estAdmin();
    }

    public function cloturer(User $user, Inventaire $inventaire): bool
    {
        return $user->estAdmin();
    }
}
