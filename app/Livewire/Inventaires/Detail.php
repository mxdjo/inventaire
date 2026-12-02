<?php

namespace App\Livewire\Inventaires;

use App\Actions\Inventaires;
use App\Enums\Etat;
use App\Enums\StatutConstat;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Affectation;
use App\Models\Inventaire;
use App\Models\Materiel;
use App\Services\RapportInventaire;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Detail extends Component
{
    use AvecMessages, WithPagination;

    public Inventaire $inventaire;

    public bool $nonVerifies = false;

    public bool $ecartsSeulement = false;

    /** @var array<int, string> Saisies de vérification, par article. */
    public array $statut = [];

    /** @var array<int, string> */
    public array $etat = [];

    /** @var array<int, string> */
    public array $commentaire = [];

    public function mount(Inventaire $inventaire): void
    {
        Gate::authorize('view', $inventaire);
        $this->inventaire = $inventaire;
    }

    public function updatedNonVerifies(): void
    {
        $this->resetPage();
    }

    public function updatedEcartsSeulement(): void
    {
        $this->resetPage();
    }

    public function verifier(Inventaires $inventaires, int $materielId): void
    {
        $materiel = Materiel::findOrFail($materielId);
        $this->tenter(fn () => $inventaires->verifier(
            Auth::user(),
            $this->inventaire,
            $materiel,
            StatutConstat::from($this->statut[$materielId] ?? 'present'),
            Etat::from($this->etat[$materielId] ?? $materiel->etat->value),
            $this->commentaire[$materielId] ?? null,
        ), "Vérification enregistrée : {$materiel->designation}.");
        unset($this->commentaire[$materielId]);
    }

    public function cloturer(Inventaires $inventaires): void
    {
        $this->tenter(fn () => $inventaires->cloturer(Auth::user(), $this->inventaire), 'Inventaire clôturé et figé.');
        $this->inventaire->refresh();
    }

    public function render(RapportInventaire $rapport)
    {
        $this->inventaire->refresh()->load(['centre', 'ouvreur', 'clotureur']);
        $lignes = $rapport->lignes($this->inventaire);
        $stats = $rapport->statistiques($lignes);

        $filtrees = $lignes;
        if ($this->nonVerifies) {
            $filtrees = $filtrees->filter(fn ($r) => ! $r['ligne']?->verifie_at);
        }
        if ($this->ecartsSeulement) {
            $filtrees = $filtrees->filter(fn ($r) => (bool) $r['ligne']?->ecart);
        }
        $filtrees = $filtrees->values();

        $parPage = 30;
        $page = $this->getPage();
        $pagine = new LengthAwarePaginator($filtrees->forPage($page, $parPage)->values(), $filtrees->count(), $parPage, $page);

        // Articles que l'administrateur connecté ne peut pas vérifier (séparation des tâches).
        $moi = Auth::user();
        $ids = $pagine->getCollection()->pluck('materiel_id');
        $interdits = $this->inventaire->separation_des_taches
            ? Materiel::withTrashed()->whereIn('id', $ids)->where('enregistre_par', $moi->id)->pluck('id')
                ->merge(Affectation::whereIn('materiel_id', $ids)->where('effectue_par', $moi->id)->pluck('materiel_id'))
                ->unique()->flip()
            : collect();

        // Valeurs par défaut des formulaires : « présent » et l'état actuel de l'article.
        $actuels = Materiel::whereIn('id', $ids)->get()->keyBy('id');
        foreach ($actuels as $mid => $m) {
            $this->statut[$mid] ??= StatutConstat::Present->value;
            $this->etat[$mid] ??= $m->etat->value;
        }

        return view('livewire.inventaires.detail', [
            'lignes' => $pagine,
            'stats' => $stats,
            'interdits' => $interdits,
            'constats' => StatutConstat::cases(),
            'etats' => Etat::choix(),
            'materielsActuels' => $actuels,
        ])->title($this->inventaire->nom);
    }
}
