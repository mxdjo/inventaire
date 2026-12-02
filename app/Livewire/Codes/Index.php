<?php

namespace App\Livewire\Codes;

use App\Actions\Codes;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Centre;
use App\Models\Materiel;
use App\Services\Codes\CodeGenerator;
use App\Support\CentreDeTravail;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Génération en masse des codes (matricules) manquants. */
#[Title('Codes des articles')]
class Index extends Component
{
    use AvecMessages;

    /** '' = tous les centres, sinon identifiant. */
    public string $centre = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->estAdmin(), 403);
        $this->centre = (string) (CentreDeTravail::actuel()->id ?? '');
    }

    public function generer(Codes $codes): void
    {
        $n = $this->tenter(fn () => $codes->genererManquants(Auth::user(), $this->centre !== '' ? (int) $this->centre : null));
        if ($n !== null) {
            $this->info = $n === 0 ? 'Aucun code manquant.' : "{$n} code(s) généré(s).";
        }
    }

    public function render(CodeGenerator $generateur)
    {
        $manquants = Materiel::whereNull('code')->selectRaw('centre_id, count(*) as n')->groupBy('centre_id')->pluck('n', 'centre_id');
        $exemple = Materiel::with('centre')->first();

        return view('livewire.codes.index', [
            'centres' => Centre::orderBy('nom')->get(),
            'manquants' => $manquants,
            'motif' => config('codes.motif'),
            'exemple' => $exemple ? $generateur->exemple($exemple) : null,
        ]);
    }
}
