<?php

namespace App\Livewire\Utilisateurs;

use App\Actions\Comptes;
use App\Actions\Coordinations;
use App\Enums\Fonction;
use App\Enums\Role;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Centre;
use App\Models\Coordination;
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

    public string $fonction = 'membre';

    /** « co:ID » pour une coordination, « ce:ID » pour un centre. */
    public string $rattachement = '';

    public string $nouvelleCoordination = '';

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
            'fonction' => $this->fonction,
            ...self::decoder($this->rattachement),
        ]), 'Utilisateur créé.') ?? [null, null];

        if ($user) {
            $this->provisoire = $mdp;
            $this->provisoirePour = "{$user->name} ({$user->identifiant})";
            // Le rattachement est conservé : on crée souvent plusieurs comptes d'une même coordination.
            $this->reset('name', 'identifiant');
        }
    }

    public function changerRole(Comptes $comptes, int $id, string $role): void
    {
        $this->tenter(fn () => $comptes->changerRole(Auth::user(), User::findOrFail($id), Role::from($role)), 'Rôle modifié.');
    }

    public function creerCoordination(Coordinations $coordinations): void
    {
        $c = $this->tenter(fn () => $coordinations->creer(Auth::user(), $this->nouvelleCoordination), 'Coordination créée.');
        if ($c) {
            $this->nouvelleCoordination = '';
            $this->rattachement = 'co:'.$c->id;
        }
    }

    /** Fonction et rattachement d'un compte existant (administrateur). */
    public function changerRattachement(Comptes $comptes, int $id, string $fonction, string $rattachement): void
    {
        $cible = User::findOrFail($id);
        $r = self::decoder($rattachement);
        $this->tenter(fn () => $comptes->changerRattachement(Auth::user(), $cible, Fonction::from($fonction), $r['coordination_id'], $r['centre_id']), 'Rattachement modifié.');
    }

    /** @return array{coordination_id: int|null, centre_id: int|null} */
    public static function decoder(string $valeur): array
    {
        [$type, $id] = array_pad(explode(':', $valeur, 2), 2, null);

        return [
            'coordination_id' => $type === 'co' ? (int) $id : null,
            'centre_id' => $type === 'ce' ? (int) $id : null,
        ];
    }

    public static function encoder(User $u): string
    {
        return $u->coordination_id ? 'co:'.$u->coordination_id : ($u->centre_id ? 'ce:'.$u->centre_id : '');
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
        $requete = User::query()->with('coordination', 'centre')->orderBy('role')->orderBy('name');
        if ($this->voirSupprimes) {
            $requete->withTrashed();
        }

        return view('livewire.utilisateurs.index', [
            'utilisateurs' => $requete->get(),
            'roles' => Role::cases(),
            'fonctions' => Fonction::cases(),
            'centres' => Centre::orderBy('nom')->get(),
            'coordinations' => Coordination::withCount(['utilisateurs' => fn ($q) => $q->where('actif', true)])->orderBy('nom')->get(),
        ]);
    }
}
