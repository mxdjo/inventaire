<?php

namespace App\Livewire\Nomenclature;

use App\Actions\Codes;
use App\Actions\Nomenclature;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Categorie;
use App\Models\Centre;
use App\Models\Materiel;
use App\Models\SousCategorie;
use App\Support\CentreDeTravail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Nomenclature des codes : catégories, sous-catégories et génération des codes. */
#[Title('Nomenclature')]
class Index extends Component
{
    use AvecMessages;

    public string $centre = '';

    public string $nomCategorie = '';

    public string $codeCategorie = '';

    public string $nomSousCategorie = '';

    public string $codeSousCategorie = '';

    public string $categorieSuggeree = '';

    public string $filtre = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->estAdmin(), 403);
        $this->centre = (string) (CentreDeTravail::actuel()->id ?? '');
    }

    /** Code proposé en direct pendant la saisie du nom. */
    public function updatedNomCategorie(): void
    {
        $this->codeCategorie = trim($this->nomCategorie) === '' ? '' : Nomenclature::proposer('categories', $this->nomCategorie);
    }

    public function updatedNomSousCategorie(): void
    {
        $this->codeSousCategorie = trim($this->nomSousCategorie) === '' ? '' : Nomenclature::proposer('sous_categories', $this->nomSousCategorie);
    }

    public function creerCategorie(Nomenclature $nomenclature): void
    {
        if ($this->tenter(fn () => $nomenclature->creerCategorie(Auth::user(), $this->nomCategorie, $this->codeCategorie), 'Catégorie ajoutée.')) {
            $this->reset('nomCategorie', 'codeCategorie');
        }
    }

    public function creerSousCategorie(Nomenclature $nomenclature): void
    {
        $ok = $this->tenter(fn () => $nomenclature->creerSousCategorie(
            Auth::user(), $this->nomSousCategorie, $this->codeSousCategorie, $this->categorieSuggeree === '' ? null : (int) $this->categorieSuggeree,
        ), 'Sous-catégorie ajoutée.');
        if ($ok) {
            $this->reset('nomSousCategorie', 'codeSousCategorie', 'categorieSuggeree');
        }
    }

    public function generer(Codes $codes): void
    {
        $r = $this->tenter(fn () => $codes->genererManquants(Auth::user(), $this->centre !== '' ? (int) $this->centre : null));
        if ($r) {
            [$generes, $incomplets] = $r;
            $this->info = ($generes ? "{$generes} code(s) généré(s)." : 'Aucun code à générer.')
                .($incomplets ? " {$incomplets} article(s) incomplet(s) : renseignez leur catégorie, sous-catégorie et emplacement." : '');
        }
    }

    public function render()
    {
        $motif = '%'.trim($this->filtre).'%';
        $sansCode = Materiel::whereNull('code')->when($this->centre !== '', fn ($q) => $q->where('centre_id', (int) $this->centre));

        return view('livewire.nomenclature.index', [
            'centres' => Centre::orderBy('nom')->get(),
            'sansCode' => $sansCode->count(),
            'categories' => Categorie::withCount(['materiels' => fn ($q) => $q])->orderBy('code')->get(),
            'sousCategories' => SousCategorie::with('categorie')
                ->when(trim($this->filtre) !== '', fn ($q) => $q->where(fn ($w) => $w->whereRaw('unaccent(nom) ILIKE unaccent(?)', [$motif])->orWhere('code', 'ILIKE', $motif)))
                ->orderBy('nom')->get(),
            'utilisations' => DB::table('materiels')->whereNull('deleted_at')->whereNotNull('sous_categorie_id')
                ->selectRaw('sous_categorie_id, count(*) as n')->groupBy('sous_categorie_id')->pluck('n', 'sous_categorie_id'),
        ]);
    }
}
