<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Entrée du journal d'audit. Table en ajout seul : toute mise à jour ou
 * suppression est refusée ici, et la base la refuse aussi (triggers).
 * Pour écrire, passer par App\Services\Journal.
 */
class Journal extends Model
{
    protected $table = 'journal';

    /** created_at est fixé par la base (DEFAULT now()). */
    public $timestamps = false;

    protected $guarded = ['id', 'created_at'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'alerte' => 'boolean',
            'donnees' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Le journal est en ajout seul : modification interdite.'));
        static::deleting(fn () => throw new LogicException('Le journal est en ajout seul : suppression interdite.'));
    }

    public function acteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acteur_id')->withTrashed();
    }

    /**
     * Entrées visibles : tout pour un administrateur. Un responsable voit les
     * événements des articles qu'il détient actuellement et ceux où il était
     * le responsable concerné au moment de l'événement.
     *
     * @param  Builder<Journal>  $query
     */
    public function scopeVisiblePour(Builder $query, User $user): void
    {
        if ($user->estAdmin()) {
            return;
        }
        $query->where(fn (Builder $q) => $q
            ->where('responsable_id', $user->id)
            ->orWhereIn('materiel_id', Materiel::select('id')->where('responsable_id', $user->id)));
    }

    /**
     * Recherche insensible aux accents dans les libellés recopiés.
     *
     * @param  Builder<Journal>  $query
     */
    public function scopeRecherche(Builder $query, ?string $texte): void
    {
        $texte = trim((string) $texte);
        if ($texte === '') {
            return;
        }
        $motif = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texte).'%';
        $query->where(function (Builder $q) use ($motif) {
            foreach (['action', 'detail', 'materiel_designation', 'materiel_code', 'centre_nom', 'acteur_nom', 'responsable_nom'] as $c) {
                $q->orWhereRaw("unaccent(coalesce({$c}, '')) ILIKE unaccent(?)", [$motif]);
            }
        });
    }

    /** @param Builder<Journal> $query */
    public function scopeAlertes(Builder $query): void
    {
        $query->where('alerte', true);
    }
}
