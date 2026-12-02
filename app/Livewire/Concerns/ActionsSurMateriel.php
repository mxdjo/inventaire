<?php

namespace App\Livewire\Concerns;

use App\Actions\Inventaires;
use App\Actions\Materiels;
use App\Actions\Transferts;
use App\Enums\Etat;
use App\Enums\StatutConstat;
use App\Exceptions\RegleMetierException;
use App\Models\Inventaire;
use App\Models\Materiel;
use App\Models\Transfert;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Actions sur un article communes à la fiche et à « Mon matériel ».
 * Les droits et règles sont vérifiés dans les actions métier.
 */
trait ActionsSurMateriel
{
    use AvecMessages;

    /** Article dont le formulaire de transfert est ouvert. */
    public ?int $transfertPour = null;

    public string $destinataireId = '';

    public string $motifTransfert = '';

    public string $commentaireRefus = '';

    /** @var array<int, string> Nouvel état choisi avant confirmation, par article. */
    public array $nouvelEtat = [];

    /** @var array<int, string> Justification d'inventaire saisie, par article. */
    public array $justifStatut = [];

    /** @var array<int, string> */
    public array $justifCommentaire = [];

    /** Changement d'état : appelé uniquement depuis le bouton « Confirmer ». */
    public function changerEtat(Materiels $materiels, int $id, string $nouveau, string $attendu): void
    {
        unset($this->nouvelEtat[$id]);
        $this->tenter(
            fn () => $materiels->changerEtat(Auth::user(), Materiel::findOrFail($id), Etat::from($nouveau), Etat::from($attendu)),
            'État mis à jour.',
        );
    }

    public function ouvrirTransfert(int $id): void
    {
        $this->transfertPour = $id;
        $this->destinataireId = '';
        $this->motifTransfert = '';
    }

    public function fermerTransfert(): void
    {
        $this->transfertPour = null;
    }

    public function demanderTransfert(Transferts $transferts, int $id): void
    {
        $this->validate(['destinataireId' => ['required', 'integer', 'exists:users,id']], ['destinataireId.required' => 'Choisissez le destinataire.']);

        $ok = $this->tenter(fn () => $transferts->demander(
            Auth::user(),
            Materiel::findOrFail($id),
            User::findOrFail((int) $this->destinataireId),
            $this->motifTransfert,
        ), 'Transfert envoyé : en attente d’acceptation.');

        if ($ok) {
            $this->transfertPour = null;
        }
    }

    public function accepterTransfert(Transferts $transferts, int $transfertId): void
    {
        $this->tenter(
            fn () => $transferts->accepter(Auth::user(), Transfert::findOrFail($transfertId)),
            'Transfert accepté : l’article est maintenant sous votre responsabilité.',
        );
    }

    public function refuserTransfert(Transferts $transferts, int $transfertId): void
    {
        $this->tenter(
            fn () => $transferts->refuser(Auth::user(), Transfert::findOrFail($transfertId), $this->commentaireRefus),
            'Transfert refusé.',
        );
        $this->commentaireRefus = '';
    }

    public function annulerTransfert(Transferts $transferts, int $transfertId): void
    {
        $this->tenter(fn () => $transferts->annuler(Auth::user(), Transfert::findOrFail($transfertId)), 'Transfert annulé.');
    }

    public function justifier(Inventaires $inventaires, int $id): void
    {
        $ok = $this->tenter(function () use ($inventaires, $id) {
            $inventaire = Inventaire::enCours() ?? throw new RegleMetierException('Aucun inventaire n’est en cours.');
            $inventaires->justifier(
                Auth::user(),
                $inventaire,
                Materiel::findOrFail($id),
                StatutConstat::from($this->justifStatut[$id] ?? 'present'),
                $this->justifCommentaire[$id] ?? null,
            );

            return true;
        }, 'Justification enregistrée.');

        if ($ok) {
            unset($this->justifCommentaire[$id]);
        }
    }
}
