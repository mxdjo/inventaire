<?php

namespace App\Livewire\Utilisateurs;

use App\Actions\Comptes;
use App\Enums\Role;
use App\Livewire\Concerns\AvecMessages;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Utilisateurs')]
class Index extends Component
{
    use AvecMessages;

    public string $name = '';

    public string $identifiant = '';

    public string $role = 'responsable';

    public bool $voirSupprimes = false;

    /** Mot de passe provisoire affiché UNE fois après création ou réinitialisation. */
    public ?string $provisoire = null;

    public ?string $provisoirePour = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function creer(Comptes $comptes): void
    {
        [$user, $mdp] = $this->tenter(fn () => $comptes->creer(Auth::user(), [
            'name' => $this->name,
            'identifiant' => $this->identifiant,
            'role' => $this->role,
        ]), 'Utilisateur créé.') ?? [null, null];

        if ($user) {
            $this->provisoire = $mdp;
            $this->provisoirePour = "{$user->name} ({$user->identifiant})";
            $this->reset('name', 'identifiant', 'role');
        }
    }

    public function changerRole(Comptes $comptes, int $id, string $role): void
    {
        $this->tenter(fn () => $comptes->changerRole(Auth::user(), User::findOrFail($id), Role::from($role)), 'Rôle modifié.');
    }

    public function desactiver(Comptes $comptes, int $id): void
    {
        $this->tenter(fn () => $comptes->desactiver(Auth::user(), User::findOrFail($id)), 'Compte désactivé.');
    }

    public function reactiver(Comptes $comptes, int $id): void
    {
        $this->tenter(fn () => $comptes->reactiver(Auth::user(), User::findOrFail($id)), 'Compte réactivé.');
    }

    public function supprimer(Comptes $comptes, int $id): void
    {
        $this->tenter(fn () => $comptes->supprimer(Auth::user(), User::findOrFail($id)), 'Compte supprimé.');
    }

    public function reinitialiser(Comptes $comptes, int $id): void
    {
        $cible = User::findOrFail($id);
        $mdp = $this->tenter(fn () => $comptes->reinitialiserMotDePasse(Auth::user(), $cible), 'Mot de passe réinitialisé.');
        if ($mdp) {
            $this->provisoire = $mdp;
            $this->provisoirePour = "{$cible->name} ({$cible->identifiant})";
        }
    }

    public function masquerProvisoire(): void
    {
        $this->provisoire = null;
        $this->provisoirePour = null;
    }

    public function render()
    {
        $requete = User::query()->orderBy('name');
        if ($this->voirSupprimes) {
            $requete->withTrashed();
        }

        return view('livewire.utilisateurs.index', [
            'utilisateurs' => $requete->get(),
            'roles' => Role::cases(),
        ]);
    }
}
