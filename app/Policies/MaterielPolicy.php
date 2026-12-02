<?php

namespace App\Policies;

use App\Models\Materiel;
use App\Models\User;

/**
 * Droits sur le matériel (PATRIMOINE.md §3). Un responsable ne voit et
 * n'agit que sur le matériel dont il est actuellement responsable.
 */
class MaterielPolicy
{
    /** La liste est toujours filtrée par Materiel::visiblePour(). */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Materiel $materiel): bool
    {
        return $user->estAdmin() || $this->estResponsable($user, $materiel);
    }

    public function create(User $user): bool
    {
        return $user->estAdmin();
    }

    public function update(User $user, Materiel $materiel): bool
    {
        return $user->estAdmin();
    }

    public function delete(User $user, Materiel $materiel): bool
    {
        return $user->estAdmin();
    }

    public function restore(User $user, Materiel $materiel): bool
    {
        return $user->estAdmin();
    }

    public function changerEtat(User $user, Materiel $materiel): bool
    {
        return $user->estAdmin() || $this->estResponsable($user, $materiel);
    }

    public function affecter(User $user, Materiel $materiel): bool
    {
        return $user->estAdmin();
    }

    public function transferer(User $user, Materiel $materiel): bool
    {
        return $user->estAdmin() || $this->estResponsable($user, $materiel);
    }

    /** Pendant un inventaire, seul le responsable actuel justifie son article. */
    public function justifier(User $user, Materiel $materiel): bool
    {
        return $this->estResponsable($user, $materiel);
    }

    public function verifier(User $user, Materiel $materiel): bool
    {
        return $user->estAdmin();
    }

    private function estResponsable(User $user, Materiel $materiel): bool
    {
        return $materiel->responsable_id !== null && $materiel->responsable_id === $user->id;
    }
}
