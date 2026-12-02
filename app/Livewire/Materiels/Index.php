<?php

namespace App\Livewire\Materiels;

use App\Enums\TypeMateriel;
use App\Models\Centre;
use App\Models\Materiel;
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

    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * Filtres communs à la liste et à l'export.
     *
     * @return array{centre: string, type: string, q: string}
     */
    public function filtres(): array
    {
        $centre = $this->centre;
        if ($centre === '' && Auth::user()->estAdmin()) {
            $centre = (string) (CentreDeTravail::actuel()->id ?? '*');
        }

        return ['centre' => $centre === '' ? '*' : $centre, 'type' => $this->type, 'q' => $this->q];
    }

    /**
     * @param  array{centre: string, type: string, q: string}  $filtres
     * @return Builder<Materiel>
     */
    public static function requete(array $filtres): Builder
    {
        return Materiel::query()
            ->visiblePour(Auth::user())
            ->when($filtres['centre'] !== '*', fn (Builder $q) => $q->where('centre_id', (int) $filtres['centre']))
            ->when($filtres['type'] !== '', fn (Builder $q) => $q->where('type', $filtres['type']))
            ->recherche($filtres['q'])
            ->with(['centre', 'responsable', 'auteur'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function render()
    {
        $filtres = $this->filtres();

        return view('livewire.materiels.index', [
            'materiels' => self::requete($filtres)->paginate(25),
            'filtres' => $filtres,
            'centres' => Centre::orderBy('nom')->get(),
            'types' => TypeMateriel::cases(),
            'centreDeTravail' => CentreDeTravail::actuel(),
        ]);
    }
}
