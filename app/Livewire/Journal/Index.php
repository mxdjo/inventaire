<?php

namespace App\Livewire\Journal;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Journal')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'responsable')]
    public string $responsable = '';

    #[Url(as: 'alertes')]
    public bool $alertes = false;

    #[Url(as: 'q')]
    public string $q = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    /** @return array{responsable: string, alertes: bool, q: string} */
    public function filtres(): array
    {
        return ['responsable' => $this->responsable, 'alertes' => $this->alertes, 'q' => $this->q];
    }

    /**
     * Requête commune à l'écran et à l'export, toujours limitée par visiblePour().
     *
     * @param  array{responsable: string, alertes: bool, q: string}  $filtres
     * @return Builder<Journal>
     */
    public static function requete(User $user, array $filtres): Builder
    {
        return Journal::query()
            ->visiblePour($user)
            ->when($user->estAdmin() && $filtres['responsable'] !== '', fn (Builder $q) => $q->where('responsable_id', (int) $filtres['responsable']))
            ->when($filtres['alertes'], fn (Builder $q) => $q->alertes())
            ->recherche($filtres['q'])
            ->orderByDesc('id');
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.journal.index', [
            'entrees' => self::requete($user, $this->filtres())->paginate(50),
            'utilisateurs' => $user->estAdmin() ? User::withTrashed()->orderBy('name')->get() : collect(),
            'filtresExport' => array_filter(['responsable' => $this->responsable, 'alertes' => $this->alertes ? 1 : null, 'q' => $this->q]),
        ]);
    }
}
