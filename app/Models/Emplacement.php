<?php

namespace App\Models;

use App\Services\Codes\Abreviation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Salle, bureau ou lieu d'un centre.
 *
 * @property int $id
 * @property int $centre_id
 * @property string $nom
 * @property string $code Code de 3 lettres (bloc SALLE du code article)
 * @property-read Centre $centre
 */
class Emplacement extends Model
{
    protected $fillable = ['centre_id', 'nom', 'code', 'created_by'];

    /** Sans code fourni, un code libre dans le centre est proposé (règle de la fiche, § 3.1). */
    protected static function booted(): void
    {
        static::creating(function (Emplacement $e) {
            if (! $e->code) {
                $pris = self::where('centre_id', $e->centre_id)->pluck('code')->all();
                $e->code = Abreviation::proposer($e->nom, $pris);
            }
            $e->code = strtoupper($e->code);
        });
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function materiels(): HasMany
    {
        return $this->hasMany(Materiel::class);
    }
}
