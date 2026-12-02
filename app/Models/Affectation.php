<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Historique d'affectation, en ajout seul.
 *
 * @property int $id
 * @property int $materiel_id
 * @property int|null $de_user_id
 * @property int|null $a_user_id
 * @property int $effectue_par
 * @property string $origine
 * @property Carbon $created_at
 */
class Affectation extends Model
{
    public $timestamps = false;

    protected $guarded = ['id', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Historique d’affectation en ajout seul.'));
        static::deleting(fn () => throw new LogicException('Historique d’affectation en ajout seul.'));
    }

    public function materiel(): BelongsTo
    {
        return $this->belongsTo(Materiel::class)->withTrashed();
    }

    public function de(): BelongsTo
    {
        return $this->belongsTo(User::class, 'de_user_id')->withTrashed();
    }

    public function a(): BelongsTo
    {
        return $this->belongsTo(User::class, 'a_user_id')->withTrashed();
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'effectue_par')->withTrashed();
    }
}
