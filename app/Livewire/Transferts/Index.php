<?php

namespace App\Livewire\Transferts;

use App\Enums\StatutTransfert;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Transfert;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Tous les transferts pour un administrateur, les siens pour un responsable. */
#[Title('Transferts')]
class Index extends Component
{
    use AvecMessages, WithPagination;

    #[Url(as: 'statut')]
    public string $statut = '';

    #[Url(as: 'personne')]
    public string $personne = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * @param  array{statut: string, personne: string}  $filtres
     * @return Builder<Transfert>
     */
    public static function requete(User $user, array $filtres): Builder
    {
        return Transfert::query()
            ->visiblePour($user)
            ->when($filtres['statut'] !== '', fn (Builder $q) => $q->where('statut', $filtres['statut']))
            ->when($user->estAdmin() && $filtres['personne'] !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('expediteur_id', (int) $filtres['personne'])
                ->orWhere('destinataire_id', (int) $filtres['personne'])))
            ->with(['materiel.centre', 'expediteur', 'destinataire', 'demandeur', 'repondant'])
            ->orderByDesc('id');
    }

    public function render()
    {
        $user = Auth::user();
        $compteurs = Transfert::visiblePour($user)->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut');

        return view('livewire.transferts.index', [
            'transferts' => self::requete($user, ['statut' => $this->statut, 'personne' => $this->personne])->paginate(30),
            'statuts' => StatutTransfert::cases(),
            'compteurs' => $compteurs,
            'utilisateurs' => $user->estAdmin() ? User::withTrashed()->orderBy('name')->get() : collect(),
            'filtresExport' => array_filter(['statut' => $this->statut, 'personne' => $this->personne]),
        ]);
    }
}
