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

    /** @param Builder<Journal> $query */
    public function scopeAlertes(Builder $query): void
    {
        $query->where('alerte', true);
    }
}
