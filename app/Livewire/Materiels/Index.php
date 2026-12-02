<?php

namespace App\Livewire\Materiels;

use App\Enums\Etat;
use App\Enums\TypeMateriel;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Materiel;
use App\Models\User;
use App\Support\CentreDeTravail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Matériel')]
class Index extends Component
{
    use WithPagination;

    /** '' = centre de travail, '*' = tous les centres, sinon identifiant du centre. */
    #[Url(as: 'centre')]
    public string $centre = '';

    #[Url(as: 'type')]
    public string $type = '';

    #[Url(as: 'q')]
    public string $q = '';

    #[Url(as: 'etat')]
    public string $etat = '';

    /** Identifiant du responsable (administrateur uniquement). */
    #[Url(as: 'responsable')]
    public string $responsable = '';

    #[Url(as: 'sans_responsable')]
    public bool $sansResponsable = false;

    /** Colonne de tri : recent, designation, code, emplacement, responsable. */
    #[Url(as: 'tri')]
    public string $tri = 'recent';

    public function trier(string $colonne): void
    {
        $this->tri = $this->tri === $colonne ? 'recent' : $colonne;
        $this->resetPage();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * Filtres communs à la liste et à l'export.
     *
     * @return array<string, mixed>
     */
    public function filtres(): array
    {
        $centre = $this->centre;
        if ($centre === '' && Auth::user()->estAdmin()) {
            $centre = (string) (CentreDeTravail::actuel()->id ?? '*');
        }

        return [
            'centre' => $centre === '' ? '*' : $centre,
            'type' => $this->type,
            'q' => $this->q,
            'etat' => $this->etat,
            'sans_responsable' => $this->sansResponsable,
            'responsable' => Auth::user()->estAdmin() ? $this->responsable : '',
            'tri' => $this->tri,
        ];
    }

    /**
     * Requête commune à la liste et à l'export, toujours limitée par visiblePour().
     *
     * @param  array<string, mixed>  $filtres
     * @return Builder<Materiel>
     */
    public static function requete(array $filtres): Builder
    {
        $centre = (string) ($filtres['centre'] ?? '*');
        $type = (string) ($filtres['type'] ?? '');
        $etat = (string) ($filtres['etat'] ?? '');

        $requete = Materiel::query()
            ->visiblePour(Auth::user())
            ->when($centre !== '*', fn (Builder $q) => $q->where('centre_id', (int) $centre))
            ->when($type !== '', fn (Builder $q) => $q->where('type', $type))
            ->when($etat === 'a_traiter', fn (Builder $q) => $q->whereIn('etat', Etat::valeursATraiter()))
            ->when(Etat::tryFrom($etat) !== null, fn (Builder $q) => $q->where('etat', $etat))
            ->when(! empty($filtres['sans_responsable']), fn (Builder $q) => $q->whereNull('responsable_id'))
            ->when(($filtres['responsable'] ?? '') !== '', fn (Builder $q) => $q->where('responsable_id', (int) $filtres['responsable']))
            ->when(($filtres['emplacement'] ?? '') !== '', fn (Builder $q) => $q->where('emplacement_id', (int) $filtres['emplacement']))
            ->recherche((string) ($filtres['q'] ?? ''))
            ->with(['centre', 'emplacement', 'sousCategorie', 'responsable.coordination', 'auteur']);

        match ($filtres['tri'] ?? 'recent') {
            'designation' => $requete->orderBy('designation'),
            'code' => $requete->orderByRaw('code IS NULL')->orderBy('code'),
            'emplacement' => $requete->orderBy(Emplacement::select('nom')->whereColumn('emplacements.id', 'materiels.emplacement_id')),
            'responsable' => $requete->orderBy(User::select('name')->whereColumn('users.id', 'materiels.responsable_id')),
            default => $requete->orderByDesc('created_at'),
        };

        return $requete->orderByDesc('id');
    }

    public function effacerFiltres(): void
    {
        $this->reset('type', 'q', 'etat', 'sansResponsable', 'responsable');
        $this->resetPage();
    }

    public function render()
    {
        $filtres = $this->filtres();

        return view('livewire.materiels.index', [
            'materiels' => self::requete($filtres)->paginate(25),
            'filtres' => $filtres,
            'centres' => Centre::orderBy('nom')->get(),
            'types' => TypeMateriel::cases(),
            'etats' => Etat::choix(),
            'filtresActifs' => $this->type !== '' || $this->q !== '' || $this->etat !== '' || $this->sansResponsable || $this->responsable !== '',
            // Personnes ayant (ou ayant pu avoir) du matériel : choix du filtre et de l'export par responsable.
            'responsables' => Auth::user()->estAdmin()
                ? User::with('coordination')->where('actif', true)->orderBy('name')->get()
                : collect(),
            'centreDeTravail' => CentreDeTravail::actuel(),
        ]);
    }
}
