<?php

namespace App\Models;

use App\Enums\Fonction;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property int|null $coordination_id
 * @property Fonction|null $fonction
 * @property-read Coordination|null $coordination
 * @property int|null $centre_id
 * @property int|null $created_by
 * @property-read Centre|null $centre
 */
#[Fillable(['name', 'identifiant', 'password', 'role', 'coordination_id', 'centre_id', 'fonction', 'actif', 'doit_changer_mot_de_passe', 'created_by'])]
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
            'fonction' => Fonction::class,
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

    public function coordination(): BelongsTo
    {
        return $this->belongsTo(Coordination::class);
    }

    /** Nombre maximal de comptes qu'un responsable de coordination ou un directeur local peut créer. */
    public const MAX_MEMBRES = 3;

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    /** « Coordination Jeunesse · Adjoint(e) », « Centre ECK de Divo · Directeur local », ou chaîne vide. */
    public function rattachement(): string
    {
        return collect([$this->coordination->nom ?? $this->centre?->nom, $this->fonction?->libelle()])->filter()->implode(' · ');
    }

    /** Responsable de coordination ou directeur local : peut créer et gérer ses membres. */
    public function peutGererMembres(): bool
    {
        return ! $this->estAdmin() && (bool) $this->fonction?->gereDesMembres();
    }

    /** Comptes (non supprimés) créés par cet utilisateur. */
    public function membresCrees(): HasMany
    {
        return $this->hasMany(self::class, 'created_by');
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
