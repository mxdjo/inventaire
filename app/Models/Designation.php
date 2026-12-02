<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $libelle
 */
class Designation extends Model
{
    protected $fillable = ['libelle'];
}
