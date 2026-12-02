<?php

namespace App\Livewire\Accueil;

use App\Enums\Etat;
use App\Models\Centre;
use App\Models\Inventaire;
use App\Models\InventaireLigne;
use App\Models\Journal;
use App\Models\Materiel;
use App\Models\Transfert;
use App\Services\RapportInventaire;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Page d'accueil : chiffres clés selon le rôle. */
#[Title('Accueil')]
class TableauDeBord extends Component
{
    public function render(RapportInventaire $rapport)
    {
        $moi = Auth::user();
        $inventaire = Inventaire::enCours()?->load('centre');

        return $moi->estAdmin()
            ? view('livewire.accueil.admin', $this->donneesAdmin($inventaire, $rapport))
            : view('livewire.accueil.responsable', $this->donneesResponsable($inventaire));
    }

    /** @return array<string, mixed> */
    private function donneesAdmin(?Inventaire $inventaire, RapportInventaire $rapport): array
    {
        $parCentre = Materiel::query()
            ->select('centre_id',
                DB::raw('count(*) as articles'),
                DB::raw("count(*) filter (where etat in ('".implode("','", Etat::valeursATraiter())."')) as pas_bons"),
                DB::raw('count(*) filter (where responsable_id is null) as non_affectes'))
            ->groupBy('centre_id')->get()->keyBy('centre_id');

        return [
            'chiffres' => [
                'articles' => Materiel::count(),
                'quantite' => (int) Materiel::sum('quantite'),
                'pasBons' => Materiel::whereIn('etat', Etat::valeursATraiter())->count(),
                'nonAffectes' => Materiel::whereNull('responsable_id')->count(),
                'sansCode' => Materiel::whereNull('code')->count(),
                'transferts' => Transfert::enAttente()->count(),
                'alertes' => Journal::alertes()->where('created_at', '>=', now()->subDays(7))->count(),
            ],
            'inventaire' => $inventaire,
            'stats' => $inventaire ? $rapport->statistiques($rapport->lignes($inventaire)) : null,
            // Seuls les centres qui ont du matériel ; les autres sont simplement comptés.
            'centres' => Centre::whereIn('id', $parCentre->keys())->orderBy('nom')->get()->map(fn (Centre $c) => [
                'centre' => $c,
                'articles' => (int) ($parCentre[$c->id]->articles ?? 0),
                'pasBons' => (int) ($parCentre[$c->id]->pas_bons ?? 0),
                'nonAffectes' => (int) ($parCentre[$c->id]->non_affectes ?? 0),
            ]),
            'centresVides' => Centre::whereNotIn('id', $parCentre->keys())->count(),
            'alertes' => Journal::alertes()->orderByDesc('id')->limit(6)->get(),
        ];
    }

    /** @return array<string, mixed> */
    private function donneesResponsable(?Inventaire $inventaire): array
    {
        $moi = Auth::user();
        $mesArticles = Materiel::where('responsable_id', $moi->id);
        $aJustifier = 0;
        if ($inventaire) {
            $ids = (clone $mesArticles)->when($inventaire->centre_id, fn ($q) => $q->where('centre_id', $inventaire->centre_id))->pluck('id');
            $justifies = InventaireLigne::where('inventaire_id', $inventaire->id)->whereIn('materiel_id', $ids)->whereNotNull('justifie_at')->count();
            $aJustifier = $ids->count() - $justifies;
        }

        return [
            'chiffres' => [
                'articles' => (clone $mesArticles)->count(),
                'pasBons' => (clone $mesArticles)->whereIn('etat', Etat::valeursATraiter())->count(),
                'transfertsRecus' => Transfert::enAttente()->where('destinataire_id', $moi->id)->count(),
                'transfertsEnvoyes' => Transfert::enAttente()->where('expediteur_id', $moi->id)->count(),
            ],
            'inventaire' => $inventaire,
            'aJustifier' => $aJustifier,
            'evenements' => Journal::visiblePour($moi)->orderByDesc('id')->limit(6)->get(),
        ];
    }
}
