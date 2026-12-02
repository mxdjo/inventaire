<?php

namespace App\Livewire\Centres;

use App\Actions\Centres;
use App\Actions\Emplacements;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Centre;
use App\Models\Emplacement;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Centres ECK et leurs emplacements (administrateurs). */
#[Title('Centres et emplacements')]
class Gestion extends Component
{
    use AvecMessages;

    #[Url(as: 'centre')]
    public ?int $centreId = null;

    public string $q = '';

    public string $nouveauCentre = '';

    public string $nouveauCode = '';

    public string $nomCentre = '';

    public string $codeCentre = '';

    public string $nouvelEmplacement = '';

    public ?int $emplacementEnEdition = null;

    public string $nomEmplacement = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->estAdmin(), 403);
        if ($this->centreId) {
            $this->choisir($this->centreId);
        }
    }

    public function choisir(int $id): void
    {
        $centre = Centre::findOrFail($id);
        $this->centreId = $centre->id;
        $this->nomCentre = $centre->nom;
        $this->codeCentre = $centre->code_court;
        $this->emplacementEnEdition = null;
        $this->resetValidation();
    }

    public function creerCentre(Centres $centres): void
    {
        $c = $this->tenter(fn () => $centres->creer(Auth::user(), ['nom' => $this->nouveauCentre, 'code_court' => $this->nouveauCode]), 'Centre créé.');
        if ($c) {
            $this->reset('nouveauCentre', 'nouveauCode');
            $this->choisir($c->id);
        }
    }

    public function modifierCentre(Centres $centres): void
    {
        $this->tenter(function () use ($centres) {
            $centres->modifier(Auth::user(), Centre::findOrFail($this->centreId), $this->nomCentre, $this->codeCentre);

            return true;
        }, 'Centre modifié.');
    }

    public function ajouterEmplacement(Emplacements $emplacements): void
    {
        $e = $this->tenter(fn () => $emplacements->creer(Auth::user(), Centre::findOrFail($this->centreId), $this->nouvelEmplacement), 'Emplacement ajouté.');
        if ($e) {
            $this->nouvelEmplacement = '';
        }
    }

    public function editerEmplacement(int $id): void
    {
        $this->emplacementEnEdition = $id;
        $this->nomEmplacement = Emplacement::findOrFail($id)->nom;
    }

    public function renommerEmplacement(Emplacements $emplacements): void
    {
        $ok = $this->tenter(function () use ($emplacements) {
            $emplacements->renommer(Auth::user(), Emplacement::findOrFail($this->emplacementEnEdition), $this->nomEmplacement);

            return true;
        }, 'Emplacement renommé.');
        if ($ok) {
            $this->emplacementEnEdition = null;
        }
    }

    public function render()
    {
        $motif = '%'.trim($this->q).'%';

        return view('livewire.centres.gestion', [
            'centres' => Centre::query()
                ->when(trim($this->q) !== '', fn ($r) => $r->whereRaw('unaccent(nom) ILIKE unaccent(?)', [$motif]))
                ->withCount(['materiels', 'emplacements'])
                ->orderBy('nom')->get(),
            'centre' => $this->centreId ? Centre::find($this->centreId) : null,
            'emplacements' => $this->centreId
                ? Emplacement::where('centre_id', $this->centreId)->withCount('materiels')->orderBy('nom')->get()
                : collect(),
        ]);
    }
}
