<?php

namespace App\Policies;

use App\Models\Centre;
use App\Models\User;

class CentrePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Seuls les administrateurs créent les centres. */
    public function create(User $user): bool
    {
        return $user->estAdmin();
    }

    public function update(User $user, Centre $centre): bool
    {
        return $user->estAdmin();
    }
}
