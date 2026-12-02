<?php

namespace App\Livewire\Materiels;

use App\Actions\Emplacements;
use App\Actions\Materiels;
use App\Enums\Etat;
use App\Enums\TypeMateriel;
use App\Livewire\Concerns\AvecMessages;
use App\Models\Categorie;
use App\Models\Centre;
use App\Models\Designation;
use App\Models\Emplacement;
use App\Models\Materiel;
use App\Models\SousCategorie;
use App\Models\User;
use App\Support\CentreDeTravail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Saisie en série : le formulaire reste ouvert après chaque enregistrement
 * et conserve type, emplacement, responsable et date (PATRIMOINE.md §5).
 */
#[Title('Ajouter du matériel')]
class Creer extends Component
{
    use AvecMessages, WithFileUploads;

    public Centre $centre;

    public string $type = 'mobilier';

    public string $categorie_id = '';

    public string $sous_categorie_id = '';

    public string $designation = '';

    public string $reference = '';

    public string $emplacement_id = '';

    public string $nouvelEmplacement = '';

    public bool $ajoutEmplacement = false;

    public string $responsable_id = '';

    public int|string $quantite = 1;

    public string $etat = 'bon';

    public string $observations = '';

    public string $date_acquisition = '';

    /** @var array<int, TemporaryUploadedFile> Plusieurs photos possibles, une seule conservée. */
    public array $photos = [];

    public int $photoChoisie = 0;

    public ?int $dernierId = null;

    public function mount(): void
    {
        Gate::authorize('create', Materiel::class);
        $this->centre = CentreDeTravail::actuel() ?? abort(409, 'Choisissez d’abord un centre.');
        $this->date_acquisition = now()->toDateString();
    }

    /** Suggestions dès 3 caractères : liste de référence + désignations déjà utilisées. */
    #[Computed]
    public function suggestions(): array
    {
        $texte = trim($this->designation);
        if (mb_strlen($texte) < 3) {
            return [];
        }
        $motif = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texte).'%';

        $reference = Designation::query()->whereRaw('unaccent(libelle) ILIKE unaccent(?)', [$motif])->pluck('libelle');
        $utilisees = DB::table('materiels')->whereNull('deleted_at')
            ->whereRaw('unaccent(designation) ILIKE unaccent(?)', [$motif])->distinct()->pluck('designation');

        return $reference->merge($utilisees)
            ->unique(fn ($l) => mb_strtolower($l))
            ->reject(fn ($l) => mb_strtolower($l) === mb_strtolower($texte))
            ->sort()->take(8)->values()->all();
    }

    /** La sous-catégorie propose sa catégorie habituelle (modifiable). */
    public function updatedSousCategorieId(): void
    {
        $suggestion = SousCategorie::find((int) $this->sous_categorie_id)?->categorie_id;
        if ($suggestion && $this->categorie_id === '') {
            $this->categorie_id = (string) $suggestion;
        }
    }

    public function choisirSuggestion(string $libelle): void
    {
        $this->designation = $libelle;
        unset($this->suggestions);
    }

    /** Ajout rapide d'un emplacement manquant, sans quitter la saisie. */
    public function ajouterEmplacement(Emplacements $emplacements): void
    {
        $e = $this->tenter(fn () => $emplacements->creer(Auth::user(), $this->centre, $this->nouvelEmplacement), 'Emplacement ajouté.');
        if ($e) {
            $this->emplacement_id = (string) $e->id;
            $this->nouvelEmplacement = '';
            $this->ajoutEmplacement = false;
        }
    }

    public function updatedPhotos(): void
    {
        $this->validate(['photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240']], [], ['photos.*' => 'photo']);
        $this->photoChoisie = 0;
    }

    public function enregistrer(Materiels $materiels): void
    {
        $this->validate(['photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240']], [], ['photos.*' => 'photo']);

        $materiel = $this->tenter(fn () => $materiels->creer(Auth::user(), $this->centre, [
            'type' => $this->type,
            'categorie_id' => $this->categorie_id,
            'sous_categorie_id' => $this->sous_categorie_id,
            'designation' => $this->designation,
            'reference' => $this->reference,
            'emplacement_id' => $this->emplacement_id,
            'responsable_id' => $this->responsable_id,
            'quantite' => $this->quantite,
            'etat' => $this->etat,
            'observations' => $this->observations,
            'date_acquisition' => $this->date_acquisition,
        ], $this->photos[$this->photoChoisie] ?? null));

        if ($materiel) {
            $this->info = 'Enregistré'.($materiel->code ? " : code {$materiel->code}" : '').'. Vous pouvez saisir le suivant.';
            $this->dernierId = $materiel->id;
            // On garde type, emplacement, responsable et date pour la saisie en série.
            // Conservés : type, catégorie, sous-catégorie, emplacement, responsable, date.
            $this->reset('designation', 'reference', 'quantite', 'etat', 'observations', 'photos', 'photoChoisie');
            $this->resetValidation();
        }
    }

    public function render()
    {
        return view('livewire.materiels.creer', [
            'types' => TypeMateriel::cases(),
            'etats' => Etat::choix(),
            'utilisateurs' => User::where('actif', true)->orderBy('name')->get(),
            'emplacements' => Emplacement::where('centre_id', $this->centre->id)->orderBy('nom')->get(),
            'categories' => Categorie::orderBy('nom')->get(),
            'sousCategories' => SousCategorie::orderBy('nom')->get(),
            'dernier' => $this->dernierId ? Materiel::find($this->dernierId) : null,
        ]);
    }
}
