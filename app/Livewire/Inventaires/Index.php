<?php

namespace App\Livewire\Inventaires;

use App\Actions\Inventaires;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Centre;
use App\Models\Inventaire;
use App\Services\RapportInventaire;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Inventaires')]
class Index extends Component
{
    use AvecMessages;

    public string $nom = '';

    public string $centre_id = '';

    public string $echeance = '';

    public bool $separation = true;

    public function mount(): void
    {
        Gate::authorize('viewAny', Inventaire::class);
        $this->nom = 'Inventaire T'.now()->quarter.' '.now()->year;
    }

    public function ouvrir(Inventaires $inventaires)
    {
        $inventaire = $this->tenter(fn () => $inventaires->ouvrir(Auth::user(), [
            'nom' => $this->nom,
            'centre_id' => $this->centre_id,
            'echeance' => $this->echeance,
            'separation_des_taches' => $this->separation,
        ]));

        return $inventaire ? $this->redirectRoute('inventaires.show', $inventaire) : null;
    }

    public function render(RapportInventaire $rapport)
    {
        $inventaires = Inventaire::with(['centre', 'ouvreur'])->orderByDesc('id')->get();

        return view('livewire.inventaires.index', [
            'inventaires' => $inventaires,
            'enCours' => $inventaires->first(fn (Inventaire $i) => $i->estOuvert()),
            'stats' => $inventaires->mapWithKeys(fn (Inventaire $i) => [$i->id => $rapport->statistiques($rapport->lignes($i))]),
            'centres' => Centre::orderBy('nom')->get(),
        ]);
    }
}
