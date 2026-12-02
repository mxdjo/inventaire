<?php

namespace App\Models;

use App\Enums\Etat;
use App\Enums\TypeMateriel;
use Database\Factories\MaterielFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $centre_id
 * @property TypeMateriel $type
 * @property string $designation
 * @property int|null $emplacement_id
 * @property-read string $nom_emplacement
 * @property-read Emplacement|null $emplacement
 * @property int|null $responsable_id
 * @property int $quantite
 * @property Etat $etat
 * @property string|null $observations
 * @property Carbon|null $date_acquisition
 * @property string|null $photo_path
 * @property string|null $code
 * @property array<int, string>|null $anciens_codes
 * @property string|null $reference
 * @property int|null $categorie_id
 * @property int|null $sous_categorie_id
 * @property-read Categorie|null $categorie
 * @property-read SousCategorie|null $sousCategorie
 * @property int $enregistre_par
 * @property Carbon $created_at
 * @property Carbon|null $deleted_at
 * @property-read Centre $centre
 * @property-read User|null $responsable
 * @property-read User $auteur
 * @property-read Affectation|null $derniereAffectation
 * @property-read InventaireLigne|null $derniereLigne
 */
class Materiel extends Model
{
    /** @use HasFactory<MaterielFactory> */
    use HasFactory, SoftDeletes;

    /** Délai pendant lequel la désignation reste modifiable (PATRIMOINE.md §5). */
    public const DELAI_RENOMMAGE_MINUTES = 60;

    protected $fillable = [
        'centre_id', 'type', 'categorie_id', 'sous_categorie_id', 'designation', 'reference', 'emplacement_id', 'responsable_id', 'quantite',
        'etat', 'observations', 'date_acquisition', 'photo_path', 'code', 'anciens_codes', 'enregistre_par',
    ];

    protected function casts(): array
    {
        return [
            'type' => TypeMateriel::class,
            'etat' => Etat::class,
            'quantite' => 'integer',
            'date_acquisition' => 'date',
            'anciens_codes' => 'array',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    public function sousCategorie(): BelongsTo
    {
        return $this->belongsTo(SousCategorie::class);
    }

    public function emplacement(): BelongsTo
    {
        return $this->belongsTo(Emplacement::class);
    }

    /** Nom de l'emplacement, ou chaîne vide (immobilier sans emplacement). */
    protected function nomEmplacement(): Attribute
    {
        return Attribute::get(fn () => $this->emplacement->nom ?? '');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id')->withTrashed();
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enregistre_par')->withTrashed();
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class)->orderByDesc('id');
    }

    public function derniereAffectation(): HasOne
    {
        return $this->hasOne(Affectation::class)->latestOfMany('id');
    }

    public function lignesInventaire(): HasMany
    {
        return $this->hasMany(InventaireLigne::class);
    }

    /** Ligne du dernier inventaire où figure l'article. */
    public function derniereLigne(): HasOne
    {
        return $this->hasOne(InventaireLigne::class)->ofMany('inventaire_id', 'max');
    }

    public function journal(): HasMany
    {
        return $this->hasMany(Journal::class)->orderByDesc('id');
    }

    /**
     * Matériel visible par un utilisateur : tout pour un administrateur,
     * uniquement le sien pour un responsable. À utiliser pour TOUTES les
     * listes, recherches et exports.
     *
     * @param  Builder<Materiel>  $query
     */
    public function scopeVisiblePour(Builder $query, User $user): void
    {
        if (! $user->estAdmin()) {
            $query->where('responsable_id', $user->id);
        }
    }

    /**
     * Recherche insensible à la casse et aux accents.
     *
     * @param  Builder<Materiel>  $query
     */
    public function scopeRecherche(Builder $query, ?string $texte): void
    {
        $texte = trim((string) $texte);
        if ($texte === '') {
            return;
        }
        $motif = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texte).'%';
        $query->where(function (Builder $q) use ($motif) {
            foreach (['designation', 'code', 'reference', 'observations'] as $colonne) {
                $q->orWhereRaw("unaccent(coalesce({$colonne}, '')) ILIKE unaccent(?)", [$motif]);
            }
            // Un ancien code (avant un changement de centre) retrouve aussi l'article.
            $q->orWhereRaw("coalesce(anciens_codes::text, '') ILIKE ?", [$motif]);
            $q->orWhereHas('emplacement', fn (Builder $e) => $e->whereRaw('unaccent(nom) ILIKE unaccent(?)', [$motif]));
            $q->orWhereHas('responsable', fn (Builder $r) => $r->whereRaw('unaccent(name) ILIKE unaccent(?)', [$motif]));
        });
    }

    /** La désignation n'est modifiable que pendant l'heure qui suit l'enregistrement. */
    public function designationModifiable(): bool
    {
        return $this->minutesRestantesPourRenommer() > 0;
    }

    public function minutesRestantesPourRenommer(): int
    {
        $limite = $this->created_at->copy()->addMinutes(self::DELAI_RENOMMAGE_MINUTES);

        return now()->lt($limite) ? (int) ceil(now()->diffInSeconds($limite) / 60) : 0;
    }
}
