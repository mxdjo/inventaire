<?php

namespace App\Livewire\Affectations;

use App\Actions\Affectations;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Materiel;
use App\Models\User;
use App\Support\CentreDeTravail;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Affectations')]
class Index extends Component
{
    use AvecMessages, WithPagination;

    /** Personne dont on consulte le matériel (« Voir le matériel de… »). */
    #[Url(as: 'de')]
    public string $voirDe = '';

    #[Url(as: 'q')]
    public string $q = '';

    public bool $nonAffectesSeulement = false;

    public function mount(): void
    {
        abort_unless(Auth::user()->estAdmin(), 403);
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedNonAffectesSeulement(): void
    {
        $this->resetPage();
    }

    public function affecter(Affectations $affectations, int $materielId, string $userId): void
    {
        $nouveau = $userId === '' ? null : User::findOrFail((int) $userId);
        $this->tenter(
            fn () => $affectations->affecter(Auth::user(), Materiel::findOrFail($materielId), $nouveau),
            $nouveau ? "Affecté à {$nouveau->name}." : 'Affectation retirée.',
        );
    }

    public function render()
    {
        $centre = CentreDeTravail::actuel();
        $utilisateurs = User::where('actif', true)->orderBy('name')->get();
        $personne = $this->voirDe !== '' ? User::withTrashed()->find((int) $this->voirDe) : null;

        return view('livewire.affectations.index', [
            'centre' => $centre,
            'utilisateurs' => $utilisateurs,
            'personne' => $personne,
            'materielDe' => $personne
                ? Materiel::where('responsable_id', $personne->id)->with('centre')->orderBy('designation')->get()
                : collect(),
            // Articles du centre de travail, les non affectés en premier.
            'materiels' => Materiel::where('centre_id', $centre?->id)
                ->when($this->nonAffectesSeulement, fn ($q) => $q->whereNull('responsable_id'))
                ->recherche($this->q)
                ->with('responsable')
                ->orderByRaw('responsable_id IS NOT NULL')
                ->orderBy('designation')
                ->paginate(30),
        ]);
    }
}
