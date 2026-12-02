<?php

namespace App\Livewire\MonMateriel;

use App\Livewire\Concerns\ActionsSurMateriel;
use App\Models\Materiel;
use App\Models\Transfert;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Écran du responsable : son matériel, les changements d'état,
 * les justifications d'inventaire et les transferts.
 */
#[Title('Mon matériel')]
class Index extends Component
{
    use ActionsSurMateriel;

    public string $q = '';

    public function render()
    {
        $moi = Auth::user();
        $materiels = Materiel::where('responsable_id', $moi->id)
            ->recherche($this->q)
            ->with(['centre', 'affectations.a', 'affectations.de', 'affectations.auteur'])
            ->orderBy('designation')
            ->get();

        return view('livewire.mon-materiel.index', $this->donneesSupplementaires($materiels) + [
            'materiels' => $materiels,
        ]);
    }

    /**
     * Données des étapes suivantes (transferts, inventaire).
     *
     * @param  Collection<int, Materiel>  $materiels
     * @return array<string, mixed>
     */
    protected function donneesSupplementaires($materiels): array
    {
        $moi = Auth::user();

        return [
            'transfertsRecus' => Transfert::enAttente()->where('destinataire_id', $moi->id)
                ->with(['materiel.centre', 'expediteur', 'demandeur'])->orderBy('demande_at')->get(),
            'transfertsEnAttente' => Transfert::enAttente()->whereIn('materiel_id', $materiels->pluck('id'))
                ->with('destinataire')->get()->keyBy('materiel_id'),
            'mesTransferts' => Transfert::visiblePour($moi)->where(fn ($q) => $q->where('expediteur_id', $moi->id)->orWhere('destinataire_id', $moi->id))
                ->with(['materiel', 'expediteur', 'destinataire'])->orderByDesc('id')->limit(50)->get(),
            'destinataires' => User::where('actif', true)->where('id', '!=', $moi->id)->orderBy('name')->get(),
        ];
    }
}
