<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $identifiant
 * @property string $password
 * @property Role $role
 * @property bool $actif
 * @property bool $doit_changer_mot_de_passe
 * @property Carbon|null $derniere_connexion_at
 */
#[Fillable(['name', 'identifiant', 'password', 'role', 'actif', 'doit_changer_mot_de_passe', 'created_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'actif' => 'boolean',
            'doit_changer_mot_de_passe' => 'boolean',
            'derniere_connexion_at' => 'datetime',
        ];
    }

    /** L'identifiant est normalisé (sans espaces, en minuscules) pour une connexion insensible à la casse. */
    protected function identifiant(): Attribute
    {
        return Attribute::make(set: fn (string $value) => mb_strtolower(trim($value)));
    }

    public function estAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function estResponsable(): bool
    {
        return $this->role === Role::Responsable;
    }

    /** Un compte peut se connecter s'il est actif et non supprimé. */
    public function peutSeConnecter(): bool
    {
        return $this->actif && ! $this->trashed();
    }
}
