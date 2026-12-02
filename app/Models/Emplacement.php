<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Salle, bureau ou lieu d'un centre.
 *
 * @property int $id
 * @property int $centre_id
 * @property string $nom
 * @property-read Centre $centre
 */
class Emplacement extends Model
{
    protected $fillable = ['centre_id', 'nom', 'created_by'];

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function materiels(): HasMany
    {
        return $this->hasMany(Materiel::class);
    }
}
