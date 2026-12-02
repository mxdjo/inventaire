<?php

namespace App\Services;

use App\Enums\ActionJournal;
use App\Models\Journal as Entree;
use App\Models\Materiel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Point d'entrée unique pour écrire dans le journal d'audit.
 *
 * Les libellés (nom de l'acteur, désignation, code, centre, nom du
 * responsable) sont recopiés dans l'entrée : le journal reste lisible
 * et exact même si ces données changent ensuite.
 */
class Journal
{
    /**
     * @param  Materiel|null  $materiel  Matériel concerné.
     * @param  User|null  $responsable  Responsable concerné au moment de l'événement.
     * @param  array<string, mixed>|null  $donnees  Anciennes / nouvelles valeurs, utiles à l'audit.
     */
    public function enregistrer(
        ActionJournal $action,
        ?string $detail = null,
        ?Materiel $materiel = null,
        ?User $responsable = null,
        bool $alerte = false,
        ?array $donnees = null,
        ?User $acteur = null,
    ): Entree {
        $acteur ??= Auth::user();

        $entree = Entree::create([
            'acteur_id' => $acteur?->id,
            'acteur_nom' => $acteur !== null ? $acteur->name : 'Système',
            'action' => $action->value,
            'detail' => $detail,
            'materiel_id' => $materiel?->id,
            'materiel_designation' => $materiel?->designation,
            'materiel_code' => $materiel?->code,
            'centre_nom' => $materiel?->loadMissing('centre')->centre->nom,
            'responsable_id' => $responsable?->id,
            'responsable_nom' => $responsable?->name,
            'alerte' => $alerte,
            'donnees' => $donnees,
            'ip' => app()->runningInConsole() ? null : Request::ip(),
        ]);

        // Recharge pour obtenir l'horodatage fixé par la base.
        return $entree->refresh();
    }
}
