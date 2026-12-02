<?php

namespace App\Livewire\Membres;

use App\Actions\Comptes;
use App\Livewire\Concerns\AvecMessages;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * « Mes membres » : un responsable de coordination ou un directeur local crée et
 * gère les comptes de ses membres (au plus User::MAX_MEMBRES).
 */
#[Title('Mes membres')]
class Index extends Component
{
    use AvecMessages;

    public string $name = '';

    public string $identifiant = '';

    public ?string $provisoire = null;

    public ?string $provisoirePour = null;

    public function mount(): void
    {
        abort_unless(Auth::user()->peutGererMembres(), 403);
    }

    public function creer(Comptes $comptes): void
    {
        [$user, $mdp] = $this->tenter(fn () => $comptes->creerMembre(Auth::user(), ['name' => $this->name, 'identifiant' => $this->identifiant]), 'Compte créé.') ?? [null, null];
        if ($user) {
            $this->provisoire = $mdp;
            $this->provisoirePour = "{$user->name} ({$user->identifiant})";
            $this->reset('name', 'identifiant');
        }
    }

    public function reinitialiser(Comptes $comptes, int $id): void
    {
        $cible = $this->membre($id);
        $mdp = $this->tenter(fn () => $comptes->reinitialiserMotDePasse(Auth::user(), $cible), 'Mot de passe réinitialisé.');
        if ($mdp) {
            $this->provisoire = $mdp;
            $this->provisoirePour = "{$cible->name} ({$cible->identifiant})";
        }
    }

    public function desactiver(Comptes $comptes, int $id): void
    {
        $this->tenter(fn () => $comptes->desactiver(Auth::user(), $this->membre($id)), 'Compte désactivé.');
    }

    public function reactiver(Comptes $comptes, int $id): void
    {
        $this->tenter(fn () => $comptes->reactiver(Auth::user(), $this->membre($id)), 'Compte réactivé.');
    }

    public function supprimer(Comptes $comptes, int $id): void
    {
        $this->tenter(fn () => $comptes->supprimer(Auth::user(), $this->membre($id)), 'Compte supprimé.');
    }

    public function masquerProvisoire(): void
    {
        $this->provisoire = null;
        $this->provisoirePour = null;
    }

    /** Uniquement parmi ses propres membres (les droits sont aussi vérifiés dans l'action). */
    private function membre(int $id): User
    {
        return User::where('created_by', Auth::id())->findOrFail($id);
    }

    public function render()
    {
        $moi = Auth::user()->load('coordination', 'centre');
        $membres = $moi->membresCrees()->orderBy('name')->get();

        return view('livewire.membres.index', [
            'moi' => $moi,
            'membres' => $membres,
            'restant' => max(0, User::MAX_MEMBRES - $membres->count()),
        ]);
    }
}
