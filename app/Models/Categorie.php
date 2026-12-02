<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie d'actif (bloc ABREV du code), ex. MOB = Mobilier.
 *
 * @property int $id
 * @property string $nom
 * @property string $code
 */
class Categorie extends Model
{
    protected $table = 'categories';

    protected $fillable = ['nom', 'code', 'created_by'];

    public function materiels(): HasMany
    {
        return $this->hasMany(Materiel::class);
    }
}
