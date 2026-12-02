<?php

namespace App\Livewire\Concerns;

use App\Actions\Materiels;
use App\Enums\Etat;
use App\Models\Materiel;
use Illuminate\Support\Facades\Auth;

/**
 * Actions sur un article communes à la fiche et à « Mon matériel ».
 * Les droits et règles sont vérifiés dans les actions métier.
 */
trait ActionsSurMateriel
{
    use AvecMessages;

    /** Changement d'état : appelé uniquement depuis le bouton « Confirmer ». */
    public function changerEtat(Materiels $materiels, int $id, string $nouveau, string $attendu): void
    {
        $this->tenter(
            fn () => $materiels->changerEtat(Auth::user(), Materiel::findOrFail($id), Etat::from($nouveau), Etat::from($attendu)),
            'État mis à jour.',
        );
    }
}
