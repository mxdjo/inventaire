<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Exceptions\RegleMetierException;
use App\Models\Affectation;
use App\Models\Materiel;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class Affectations
{
    public function __construct(private Journal $journal, private Transferts $transferts) {}

    /**
     * Affecte un article à un utilisateur (ou retire l'affectation si null).
     * Un transfert en attente pour cet article devient invalide.
     */
    public function affecter(User $acteur, Materiel $materiel, ?User $nouveau): void
    {
        Gate::forUser($acteur)->authorize('affecter', $materiel);

        if ($nouveau && ! $nouveau->peutSeConnecter()) {
            throw new RegleMetierException("{$nouveau->name} n’a pas de compte actif : affectation impossible.");
        }

        DB::transaction(function () use ($acteur, $materiel, $nouveau) {
            $materiel = Materiel::lockForUpdate()->findOrFail($materiel->id);
            $ancien = $materiel->responsable;

            if ($ancien?->id === $nouveau?->id) {
                return;
            }

            // Le transfert en attente n'a plus d'objet : l'article change de main.
            $this->transferts->invaliderEnAttente($materiel, 'Article réaffecté par un administrateur', $acteur);

            $materiel->update(['responsable_id' => $nouveau?->id]);
            $materiel->load('responsable');

            Affectation::create([
                'materiel_id' => $materiel->id,
                'de_user_id' => $ancien?->id,
                'a_user_id' => $nouveau?->id,
                'effectue_par' => $acteur->id,
                'origine' => 'manuelle',
            ]);

            $this->journal->enregistrer(
                ActionJournal::Affectation,
                ($ancien->name ?? 'non affecté').' → '.($nouveau->name ?? 'non affecté'),
                $materiel,
                // Responsable concerné au moment de l'événement : l'ancien (le nouveau
                // voit l'entrée de toute façon, l'article étant désormais le sien).
                $ancien ?? $nouveau,
                acteur: $acteur,
            );
        });
    }
}
