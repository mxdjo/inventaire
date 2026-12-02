<?php

namespace App\Exports;

use App\Models\Inventaire;
use App\Models\InventaireLigne;
use App\Services\RapportInventaire;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;

/** Rapport d'inventaire : résultat par article, justification, vérification, écart. */
class InventaireExport extends ExportEck implements FromCollection
{
    protected array $colonnesDate = ['J', 'O'];

    public function __construct(private Inventaire $inventaire) {}

    public function collection(): Collection
    {
        return app(RapportInventaire::class)->lignes($this->inventaire);
    }

    public function title(): string
    {
        return 'Inventaire';
    }

    public function headings(): array
    {
        return ['Centre ECK', 'Code', 'Désignation', 'Emplacement', 'Responsable', 'Quantité',
            $this->inventaire->estOuvert() ? 'État actuel' : 'État au gel',
            'Justification responsable', 'Commentaire responsable', 'Date justification',
            'Vérification équipe', 'État constaté', 'Commentaire équipe', 'Vérifié par', 'Date vérification',
            'Écart justification/vérification', 'Résultat'];
    }

    /** @param  array<string, mixed>  $r */
    public function map(mixed $r): array
    {
        /** @var InventaireLigne|null $l */
        $l = $r['ligne'];

        return [
            $r['centre'],
            $r['code'] ?? '',
            $r['designation'],
            $r['emplacement'],
            $r['responsable'] ?? '',
            $r['quantite'],
            $r['etat'],
            $l?->justification_statut?->libelle() ?? '',
            $l->justification_commentaire ?? '',
            $this->date($l?->justifie_at),
            $l?->verification_statut?->libelle() ?? '',
            $l?->verification_etat?->libelle() ?? '',
            $l->verification_commentaire ?? '',
            $l->verifiePar->name ?? '',
            $this->date($l?->verifie_at),
            $l?->ecart ? 'Oui' : '',
            $l ? $l->resultat() : 'Non vérifié',
        ];
    }
}
