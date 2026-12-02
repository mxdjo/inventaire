<?php

namespace App\Livewire\Emplacements;

use App\Models\Emplacement;
use App\Models\Materiel;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Vue « Emplacement » : tout le matériel d'une salle, avec le dernier constat
 * d'inventaire de chaque article, pour voir ce qui manque.
 */
class Vue extends Component
{
    public Emplacement $emplacement;

    public function mount(Emplacement $emplacement): void
    {
        abort_unless(Auth::user()->estAdmin(), 403);
        $this->emplacement = $emplacement->load('centre');
    }

    public function render()
    {
        $lignes = Materiel::where('emplacement_id', $this->emplacement->id)
            ->with(['sousCategorie', 'responsable', 'derniereLigne.inventaire'])
            ->orderBy('designation')->get();

        return view('livewire.emplacements.vue', [
            'lignes' => $lignes,
            'manquants' => $lignes->filter(fn (Materiel $m) => in_array(
                ($m->derniereLigne->verification_statut ?? $m->derniereLigne?->justification_statut)?->value,
                ['absent'], true,
            ))->count(),
        ])->title($this->emplacement->nom);
    }
}
