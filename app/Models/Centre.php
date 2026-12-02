<?php

namespace App\Models;

use Database\Factories\CentreFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nom
 * @property string $code_court
 */
class Centre extends Model
{
    /** @use HasFactory<CentreFactory> */
    use HasFactory;

    protected $fillable = ['nom', 'code_court', 'created_by'];

    protected function codeCourt(): Attribute
    {
        return Attribute::make(set: fn (string $value) => mb_strtoupper(trim($value)));
    }
}
