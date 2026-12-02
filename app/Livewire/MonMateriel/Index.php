<?php

namespace App\Livewire\MonMateriel;

use App\Livewire\Concerns\ActionsSurMateriel;
use App\Models\Materiel;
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
        return [];
    }
}
