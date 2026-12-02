<?php

namespace App\Livewire\Centres;

use App\Actions\Centres;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Centre;
use App\Support\CentreDeTravail;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * « Dans quel Centre ECK travaillez-vous ? » : choisi une fois par session.
 */
#[Title('Centre de travail')]
class Choix extends Component
{
    use AvecMessages;

    public ?int $centreId = null;

    public string $nom = '';

    public string $codeCourt = '';

    public string $retour = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->estAdmin(), 403);
        $this->centreId = CentreDeTravail::actuel()?->id;
        $this->retour = (string) request()->query('retour', '');
    }

    public function choisir()
    {
        $this->validate(['centreId' => ['required', 'integer', 'exists:centres,id']], ['centreId.required' => 'Choisissez un centre.']);
        CentreDeTravail::definir(Centre::findOrFail($this->centreId));

        return $this->redirect($this->urlDeRetour(), navigate: false);
    }

    public function creer(Centres $centres)
    {
        $centre = $this->tenter(fn () => $centres->creer(Auth::user(), ['nom' => $this->nom, 'code_court' => $this->codeCourt]), 'Centre créé.');

        if ($centre) {
            CentreDeTravail::definir($centre);

            return $this->redirect($this->urlDeRetour(), navigate: false);
        }

        return null;
    }

    /** N'accepte qu'un chemin interne, pour éviter toute redirection vers un autre site. */
    private function urlDeRetour(): string
    {
        return str_starts_with($this->retour, '/') && ! str_starts_with($this->retour, '//')
            ? $this->retour
            : route('accueil');
    }

    public function render()
    {
        return view('livewire.centres.choix', ['centres' => Centre::orderBy('nom')->get()]);
    }
}
