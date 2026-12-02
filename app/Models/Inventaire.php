<?php

namespace App\Models;

use App\Enums\StatutInventaire;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nom
 * @property int|null $centre_id
 * @property Carbon|null $echeance
 * @property StatutInventaire $statut
 * @property bool $separation_des_taches
 * @property int $ouvert_par
 * @property Carbon $ouvert_at
 * @property int|null $cloture_par
 * @property Carbon|null $cloture_at
 * @property int|null $nb_articles
 * @property-read Centre|null $centre
 * @property-read User $ouvreur
 * @property-read User|null $clotureur
 */
class Inventaire extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'statut' => StatutInventaire::class,
            'separation_des_taches' => 'boolean',
            'echeance' => 'date',
            'ouvert_at' => 'datetime',
            'cloture_at' => 'datetime',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function ouvreur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ouvert_par')->withTrashed();
    }

    public function clotureur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cloture_par')->withTrashed();
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(InventaireLigne::class);
    }

    public function estOuvert(): bool
    {
        return $this->statut === StatutInventaire::Ouvert;
    }

    public static function enCours(): ?self
    {
        return self::where('statut', StatutInventaire::Ouvert->value)->first();
    }

    /** Libellé du périmètre (« Tous les centres » ou nom du centre). */
    public function perimetreLibelle(): string
    {
        return $this->centre->nom ?? 'Tous les centres';
    }

    /**
     * Matériel (non supprimé) du périmètre de l'inventaire.
     *
     * @return Builder<Materiel>
     */
    public function materielsDuPerimetre(): Builder
    {
        return Materiel::query()->when($this->centre_id, fn (Builder $q) => $q->where('centre_id', $this->centre_id));
    }

    public function couvre(Materiel $materiel): bool
    {
        return $this->centre_id === null || $this->centre_id === $materiel->centre_id;
    }
}
