<?php

namespace App\Exports;

use App\Models\Transfert;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;

class TransfertsExport extends ExportEck implements FromQuery
{
    protected array $colonnesDateHeure = ['A', 'J'];

    /** @param  Builder<Transfert>  $requete  Requête déjà limitée par Transfert::visiblePour(). */
    public function __construct(private Builder $requete) {}

    public function query(): Builder
    {
        return $this->requete->clone();
    }

    public function title(): string
    {
        return 'Transferts';
    }

    public function headings(): array
    {
        return ['Date de la demande', 'Article', 'Code', 'Centre ECK', 'De', 'À', 'Statut', 'Demandé par', 'Motif',
            'Date de réponse', 'Répondu par', 'Commentaire de réponse', 'Raison d’invalidité'];
    }

    /** @param  Transfert  $t */
    public function map(mixed $t): array
    {
        return [
            $this->date($t->demande_at),
            $t->materiel->designation,
            $t->materiel->code ?? '',
            $t->materiel->centre->nom,
            $t->expediteur->name,
            $t->destinataire->name,
            $t->statut->libelle(),
            $t->demandeur->name,
            $t->motif ?? '',
            $this->date($t->repondu_at),
            $t->repondant->name ?? '',
            $t->commentaire_reponse ?? '',
            $t->raison_invalidite ?? '',
        ];
    }
}
