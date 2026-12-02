<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Enums\StatutTransfert;
use App\Exceptions\RegleMetierException;
use App\Models\Affectation;
use App\Models\Materiel;
use App\Models\Transfert;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Transferts entre responsables (PATRIMOINE.md §5).
 *
 * L'article reste sous la responsabilité de l'expéditeur jusqu'à
 * l'acceptation. Si l'article change de responsable ou est supprimé
 * entre-temps, le transfert devient invalide.
 */
class Transferts
{
    public function __construct(private Journal $journal) {}

    public function demander(User $acteur, Materiel $materiel, User $destinataire, ?string $motif = null): Transfert
    {
        Gate::forUser($acteur)->authorize('transferer', $materiel);

        try {
            return DB::transaction(function () use ($acteur, $materiel, $destinataire, $motif) {
                $materiel = Materiel::lockForUpdate()->findOrFail($materiel->id);
                $expediteur = $materiel->responsable;

                if (! $expediteur) {
                    throw new RegleMetierException('Cet article n’est affecté à personne : utilisez l’affectation plutôt qu’un transfert.');
                }
                if ($destinataire->id === $expediteur->id) {
                    throw new RegleMetierException('L’article est déjà sous la responsabilité de cette personne.');
                }
                if (! $destinataire->peutSeConnecter()) {
                    throw new RegleMetierException("{$destinataire->name} n’a pas de compte actif.");
                }
                if (Transfert::enAttente()->where('materiel_id', $materiel->id)->exists()) {
                    throw new RegleMetierException('Un transfert est déjà en attente pour cet article.');
                }

                $transfert = Transfert::create([
                    'materiel_id' => $materiel->id,
                    'expediteur_id' => $expediteur->id,
                    'destinataire_id' => $destinataire->id,
                    'motif' => trim((string) $motif) ?: null,
                    'statut' => StatutTransfert::EnAttente,
                    'demande_par' => $acteur->id,
                    'demande_at' => now(),
                ]);

                $this->journal->enregistrer(
                    ActionJournal::TransfertDemande,
                    "{$expediteur->name} → {$destinataire->name}".($transfert->motif ? " — {$transfert->motif}" : ''),
                    $materiel,
                    $expediteur,
                    acteur: $acteur,
                );

                return $transfert;
            });
        } catch (UniqueConstraintViolationException) {
            // Deux demandes simultanées : l'index unique partiel en refuse une.
            throw new RegleMetierException('Un transfert est déjà en attente pour cet article.');
        }
    }

    public function accepter(User $acteur, Transfert $transfert): void
    {
        Gate::forUser($acteur)->authorize('repondre', $transfert);

        $invalide = DB::transaction(function () use ($acteur, $transfert) {
            $transfert = $this->verrouillerEnAttente($transfert);
            $materiel = Materiel::withTrashed()->lockForUpdate()->findOrFail($transfert->materiel_id);

            // L'article a changé de main ou a été supprimé : le transfert n'a plus d'objet.
            if ($materiel->trashed() || $materiel->responsable_id !== $transfert->expediteur_id) {
                $this->invalider($transfert, $materiel->trashed() ? 'Article supprimé' : 'Article réaffecté entre-temps', $acteur);

                return true;
            }

            $materiel->update(['responsable_id' => $acteur->id]);
            $materiel->load('responsable');

            $transfert->update([
                'statut' => StatutTransfert::Accepte,
                'repondu_par' => $acteur->id,
                'repondu_at' => now(),
            ]);

            Affectation::create([
                'materiel_id' => $materiel->id,
                'de_user_id' => $transfert->expediteur_id,
                'a_user_id' => $acteur->id,
                'effectue_par' => $acteur->id,
                'origine' => 'transfert',
                'transfert_id' => $transfert->id,
            ]);

            $this->journal->enregistrer(
                ActionJournal::TransfertAccepte,
                "{$transfert->expediteur->name} → {$acteur->name}",
                $materiel,
                $transfert->expediteur,
                acteur: $acteur,
            );

            return false;
        });

        if ($invalide) {
            throw new RegleMetierException('Transfert invalide : l’article a changé de responsable ou a été supprimé entre-temps.');
        }
    }

    public function refuser(User $acteur, Transfert $transfert, ?string $commentaire = null): void
    {
        Gate::forUser($acteur)->authorize('repondre', $transfert);

        DB::transaction(function () use ($acteur, $transfert, $commentaire) {
            $transfert = $this->verrouillerEnAttente($transfert);
            $transfert->update([
                'statut' => StatutTransfert::Refuse,
                'repondu_par' => $acteur->id,
                'repondu_at' => now(),
                'commentaire_reponse' => trim((string) $commentaire) ?: null,
            ]);

            $this->journal->enregistrer(
                ActionJournal::TransfertRefuse,
                "{$transfert->expediteur->name} → {$acteur->name} refusé".($transfert->commentaire_reponse ? " — {$transfert->commentaire_reponse}" : ''),
                $transfert->materiel,
                $transfert->expediteur,
                acteur: $acteur,
            );
        });
    }

    public function annuler(User $acteur, Transfert $transfert): void
    {
        Gate::forUser($acteur)->authorize('annuler', $transfert);

        DB::transaction(function () use ($acteur, $transfert) {
            $transfert = $this->verrouillerEnAttente($transfert);
            $transfert->update([
                'statut' => StatutTransfert::Annule,
                'repondu_par' => $acteur->id,
                'repondu_at' => now(),
            ]);

            $this->journal->enregistrer(
                ActionJournal::TransfertAnnule,
                "{$transfert->expediteur->name} → {$transfert->destinataire->name} annulé",
                $transfert->materiel,
                $transfert->expediteur,
                acteur: $acteur,
            );
        });
    }

    /**
     * Invalide le transfert en attente d'un article (appelé lors d'une
     * réaffectation ou d'une suppression, dans la même transaction).
     */
    public function invaliderEnAttente(Materiel $materiel, string $raison, User $acteur): void
    {
        $transfert = Transfert::enAttente()->where('materiel_id', $materiel->id)->lockForUpdate()->first();
        if ($transfert) {
            $this->invalider($transfert, $raison, $acteur);
        }
    }

    private function invalider(Transfert $transfert, string $raison, User $acteur): void
    {
        $transfert->update([
            'statut' => StatutTransfert::Invalide,
            'repondu_at' => now(),
            'raison_invalidite' => $raison,
        ]);

        $this->journal->enregistrer(
            ActionJournal::TransfertInvalide,
            "{$transfert->expediteur->name} → {$transfert->destinataire->name} : {$raison}",
            $transfert->materiel,
            $transfert->expediteur,
            acteur: $acteur,
        );
    }

    private function verrouillerEnAttente(Transfert $transfert): Transfert
    {
        $transfert = Transfert::lockForUpdate()->findOrFail($transfert->id);
        if (! $transfert->estEnAttente()) {
            throw new RegleMetierException('Ce transfert a déjà été traité ('.mb_strtolower($transfert->statut->libelle()).').');
        }

        return $transfert;
    }
}
