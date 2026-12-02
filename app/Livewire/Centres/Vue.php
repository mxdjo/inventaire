<?php

namespace App\Livewire\Centres;

use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Materiel;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** Vue « Centre » : tout le matériel du centre, regroupé par emplacement. */
class Vue extends Component
{
    public Centre $centre;

    public string $q = '';

    public function mount(Centre $centre): void
    {
        abort_unless(Auth::user()->estAdmin(), 403);
        $this->centre = $centre;
    }

    public function render()
    {
        $materiels = Materiel::where('centre_id', $this->centre->id)
            ->recherche($this->q)
            ->with(['emplacement', 'sousCategorie', 'responsable'])
            ->orderBy('designation')->get();
        $parEmplacement = $materiels->groupBy(fn (Materiel $m) => $m->emplacement_id ?? 0);

        return view('livewire.centres.vue', [
            'emplacements' => Emplacement::where('centre_id', $this->centre->id)->orderBy('nom')->get(),
            'parEmplacement' => $parEmplacement,
            'stats' => [
                'lignes' => $materiels->count(),
                'unites' => $materiels->sum('quantite'),
                'aTraiter' => $materiels->reject(fn ($m) => $m->etat->enService())->count(),
                'sansCode' => $materiels->whereNull('code')->count(),
            ],
        ])->title($this->centre->nom);
    }
}
