<?php

namespace App\Exports;

use App\Models\Journal;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;

class JournalExport extends ExportEck implements FromQuery
{
    protected array $colonnesDateHeure = ['A'];

    /** @param  Builder<Journal>  $requete  Requête déjà limitée par Journal::visiblePour(). */
    public function __construct(private Builder $requete) {}

    public function query(): Builder
    {
        return $this->requete->clone();
    }

    public function title(): string
    {
        return 'Journal';
    }

    public function headings(): array
    {
        return ['Date', 'Action', 'Détail', 'Alerte', 'Centre ECK', 'Code', 'Désignation', 'Responsable', 'Effectué par'];
    }

    /** @param  Journal  $l */
    public function map(mixed $l): array
    {
        return [
            $this->date($l->created_at),
            $l->action,
            $l->detail ?? '',
            $l->alerte ? 'Oui' : '',
            $l->centre_nom ?? '',
            $l->materiel_code ?? '',
            $l->materiel_designation ?? '',
            $l->responsable_nom ?? '',
            $l->acteur_nom,
        ];
    }
}
