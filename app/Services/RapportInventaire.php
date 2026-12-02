<?php

namespace App\Services;

use App\Enums\Etat;
use App\Models\Inventaire;
use App\Models\InventaireLigne;
use App\Models\Materiel;
use Illuminate\Support\Collection;

/**
 * Lignes du rapport d'un inventaire.
 *  - Inventaire ouvert : état actuel du matériel du périmètre + constats.
 *  - Inventaire clos : UNIQUEMENT la copie figée ; le rapport ne change donc
 *    plus, quelles que soient les modifications ultérieures du matériel.
 *
 * Chaque ligne : materiel_id, centre, code, designation, emplacement, responsable,
 * quantite, etat (libellé) et ligne (InventaireLigne ou null si rien de saisi).
 */
class RapportInventaire
{
    public function lignes(Inventaire $inventaire): Collection
    {
        if (! $inventaire->estOuvert()) {
            return InventaireLigne::where('inventaire_id', $inventaire->id)
                ->with(['justifiePar', 'verifiePar'])
                ->orderBy('fige_responsable_nom')->orderBy('fige_designation')->orderBy('id')
                ->get()
                ->toBase()
                ->map(fn (InventaireLigne $l) => [
                    'materiel_id' => $l->materiel_id,
                    'centre' => $l->fige_centre,
                    'code' => $l->fige_code,
                    'designation' => $l->fige_designation.($l->fige_supprime ? ' (supprimé)' : ''),
                    'emplacement' => $l->fige_emplacement,
                    'responsable' => $l->fige_responsable_nom,
                    'quantite' => $l->fige_quantite,
                    'etat' => Etat::tryFrom((string) $l->fige_etat)?->libelle() ?? '',
                    'ligne' => $l,
                ]);
        }

        $lignes = InventaireLigne::where('inventaire_id', $inventaire->id)
            ->with(['justifiePar', 'verifiePar'])->get()->keyBy('materiel_id');

        return $inventaire->materielsDuPerimetre()
            ->with(['centre', 'emplacement', 'responsable'])
            ->get()
            ->toBase()
            ->sortBy(fn (Materiel $m) => mb_strtolower(($m->responsable->name ?? 'zzz').' '.$m->designation))
            ->values()
            ->map(fn (Materiel $m) => [
                'materiel_id' => $m->id,
                'centre' => $m->centre->nom,
                'code' => $m->code,
                'designation' => $m->designation,
                'emplacement' => $m->nom_emplacement,
                'responsable' => $m->responsable->name ?? '',
                'quantite' => $m->quantite,
                'etat' => $m->etat->libelle(),
                'ligne' => $lignes->get($m->id),
            ]);
    }

    /**
     * @return array{total: int, justifies: int, verifies: int, ecarts: int, anomalies: int}
     */
    public function statistiques(Collection $lignes): array
    {
        $constats = $lignes->pluck('ligne')->filter();

        return [
            'total' => $lignes->count(),
            'justifies' => $constats->whereNotNull('justifie_at')->count(),
            'verifies' => $constats->whereNotNull('verifie_at')->count(),
            'ecarts' => $constats->where('ecart', true)->count(),
            'anomalies' => $constats->filter(fn (InventaireLigne $l) => $l->resultat() === 'Anomalie')->count(),
        ];
    }
}
