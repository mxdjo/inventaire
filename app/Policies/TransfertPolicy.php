<?php

namespace App\Policies;

use App\Models\Transfert;
use App\Models\User;

class TransfertPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Transfert $t): bool
    {
        return $user->estAdmin() || in_array($user->id, [$t->expediteur_id, $t->destinataire_id, $t->demande_par], true);
    }

    /** Seul le destinataire accepte ou refuse. */
    public function repondre(User $user, Transfert $t): bool
    {
        return $user->id === $t->destinataire_id;
    }

    /** L'expéditeur (ou la personne qui a fait la demande) peut annuler. */
    public function annuler(User $user, Transfert $t): bool
    {
        return in_array($user->id, [$t->expediteur_id, $t->demande_par], true);
    }
}
