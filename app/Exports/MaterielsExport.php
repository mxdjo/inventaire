<?php

namespace App\Exports;

use App\Models\Materiel;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;

class MaterielsExport extends ExportEck implements FromQuery
{
    protected array $colonnesDate = ['P', 'Q', 'T'];

    /** @param  Builder<Materiel>  $requete  Requête déjà filtrée par Materiel::visiblePour(). */
    public function __construct(private Builder $requete) {}

    public function query(): Builder
    {
        return $this->requete->clone()->with(['centre', 'emplacement', 'categorie', 'sousCategorie', 'responsable.coordination', 'auteur', 'derniereAffectation', 'derniereLigne.inventaire']);
    }

    public function title(): string
    {
        return 'Matériel';
    }

    public function headings(): array
    {
        return ['Code', 'Anciens codes', 'Centre ECK', 'Type', 'Catégorie', 'Type d’article', 'Désignation', 'Référence', 'Emplacement',
            'Responsable', 'Coordination', 'Quantité', 'État', 'Observations', 'Date d’acquisition', 'Affecté le',
            'Dernier inventaire', 'Résultat au dernier inventaire', 'Enregistré par', 'Date d’enregistrement'];
    }

    /** @param  Materiel  $m */
    public function map(mixed $m): array
    {
        return [
            $m->code ?? '',
            implode(', ', $m->anciens_codes ?? []),
            $m->centre->nom,
            $m->type->libelle(),
            $m->categorie->nom ?? '',
            $m->sousCategorie->nom ?? '',
            $m->designation,
            $m->reference ?? '',
            $m->nom_emplacement,
            $m->responsable->name ?? '',
            $m->responsable?->estAdmin() ? 'Administration' : ($m->responsable->coordination->nom ?? ''),
            $m->quantite,
            $m->etat->libelle(),
            $m->observations ?? '',
            $this->date($m->date_acquisition),
            $m->responsable ? $this->date($m->derniereAffectation?->created_at) : '',
            $m->derniereLigne->inventaire->nom ?? '',
            $m->derniereLigne?->resultat() ?? '',
            $m->auteur->name,
            $this->date($m->created_at),
        ];
    }
}
