<?php

namespace App\Livewire\Materiels;

use App\Actions\Affectations;
use App\Actions\Materiels;
use App\Enums\TypeMateriel;
use App\Livewire\Concerns\ActionsSurMateriel;
use App\Models\Emplacement;
use App\Models\Materiel;
use App\Models\Transfert;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;

class Fiche extends Component
{
    use ActionsSurMateriel, WithFileUploads;

    public Materiel $materiel;

    public bool $renommage = false;

    public string $nouveauNom = '';

    public bool $edition = false;

    /** @var array<string, mixed> */
    public array $form = [];

    public $photo = null;

    public string $motifSuppression = '';

    public function mount(Materiel $materiel): void
    {
        Gate::authorize('view', $materiel);
        $this->materiel = $materiel;
    }

    /** Droits revérifiés à chaque requête Livewire (l'article a pu changer de responsable). */
    public function hydrate(): void
    {
        Gate::authorize('view', $this->materiel->fresh() ?? abort(404));
    }

    public function ouvrirRenommage(): void
    {
        $this->renommage = true;
        $this->nouveauNom = $this->materiel->designation;
    }

    public function renommer(Materiels $materiels): void
    {
        $ok = $this->tenter(function () use ($materiels) {
            $materiels->renommer(Auth::user(), $this->materiel, $this->nouveauNom);

            return true;
        }, 'Nom modifié.');
        if ($ok) {
            $this->renommage = false;
        }
    }

    public function ouvrirEdition(): void
    {
        Gate::authorize('update', $this->materiel);
        $m = $this->materiel;
        $this->form = [
            'type' => $m->type->value,
            'emplacement_id' => (string) ($m->emplacement_id ?? ''),
            'quantite' => $m->quantite,
            'observations' => (string) $m->observations,
            'date_acquisition' => $m->date_acquisition?->toDateString() ?? '',
        ];
        $this->edition = true;
    }

    public function modifier(Materiels $materiels): void
    {
        $this->validate(['photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240']]);
        $ok = $this->tenter(function () use ($materiels) {
            $materiels->modifier(Auth::user(), $this->materiel, $this->form, $this->photo);

            return true;
        }, 'Article modifié.');
        if ($ok) {
            $this->edition = false;
            $this->photo = null;
        }
    }

    public function supprimer(Materiels $materiels)
    {
        $ok = $this->tenter(function () use ($materiels) {
            $materiels->supprimer(Auth::user(), $this->materiel, $this->motifSuppression ?: null);

            return true;
        });
        if ($ok) {
            session()->flash('statut', 'Article placé dans la corbeille.');

            return $this->redirectRoute('materiels.index');
        }

        return null;
    }

    public function affecter(Affectations $affectations, string $userId): void
    {
        $nouveau = $userId === '' ? null : User::findOrFail((int) $userId);
        $this->tenter(fn () => $affectations->affecter(Auth::user(), $this->materiel, $nouveau), 'Affectation enregistrée.');
    }

    public function render()
    {
        $this->materiel->refresh()->load(['centre', 'emplacement', 'responsable', 'auteur', 'affectations.a', 'affectations.de', 'affectations.auteur']);

        return view('livewire.materiels.fiche', [
            'm' => $this->materiel,
            'journal' => $this->materiel->journal()->limit(200)->get(),
            'types' => TypeMateriel::cases(),
            'emplacements' => Emplacement::where('centre_id', $this->materiel->centre_id)->orderBy('nom')->get(),
            'utilisateurs' => Auth::user()->estAdmin() ? User::where('actif', true)->orderBy('name')->get() : collect(),
            'transfertsEnAttente' => Transfert::enAttente()->where('materiel_id', $this->materiel->id)->with('destinataire')->get()->keyBy('materiel_id'),
            'destinataires' => User::where('actif', true)->where('id', '!=', Auth::id())->orderBy('name')->get(),
            'transferts' => Transfert::where('materiel_id', $this->materiel->id)->visiblePour(Auth::user())
                ->with(['expediteur', 'destinataire'])->orderByDesc('id')->get(),
        ])->title($this->materiel->designation);
    }
}
