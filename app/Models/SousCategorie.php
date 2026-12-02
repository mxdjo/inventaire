<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sous-catégorie : le type d'article (bloc SOUSCAT du code), ex. CHA = Chaise.
 * La catégorie associée n'est qu'une suggestion à la saisie.
 *
 * @property int $id
 * @property string $nom
 * @property string $code
 * @property int|null $categorie_id
 * @property-read Categorie|null $categorie
 */
class SousCategorie extends Model
{
    protected $table = 'sous_categories';

    protected $fillable = ['nom', 'code', 'categorie_id', 'created_by'];

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }
}
