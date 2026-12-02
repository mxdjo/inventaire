<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nom
 */
class Coordination extends Model
{
    protected $fillable = ['nom', 'created_by'];

    public function utilisateurs(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
