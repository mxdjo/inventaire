<?php

namespace App\Models;

use App\Enums\StatutTransfert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $materiel_id
 * @property int $expediteur_id
 * @property int $destinataire_id
 * @property string|null $motif
 * @property StatutTransfert $statut
 * @property int $demande_par
 * @property Carbon $demande_at
 * @property int|null $repondu_par
 * @property Carbon|null $repondu_at
 * @property string|null $commentaire_reponse
 * @property string|null $raison_invalidite
 * @property-read Materiel $materiel
 * @property-read User $expediteur
 * @property-read User $destinataire
 * @property-read User $demandeur
 * @property-read User|null $repondant
 */
class Transfert extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'statut' => StatutTransfert::class,
            'demande_at' => 'datetime',
            'repondu_at' => 'datetime',
        ];
    }

    public function materiel(): BelongsTo
    {
        return $this->belongsTo(Materiel::class)->withTrashed();
    }

    public function expediteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expediteur_id')->withTrashed();
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinataire_id')->withTrashed();
    }

    public function demandeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'demande_par')->withTrashed();
    }

    public function repondant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'repondu_par')->withTrashed();
    }

    public function estEnAttente(): bool
    {
        return $this->statut === StatutTransfert::EnAttente;
    }

    /**
     * Transferts visibles : tous pour un administrateur, sinon ceux où
     * l'utilisateur est expéditeur, destinataire ou demandeur.
     *
     * @param  Builder<Transfert>  $query
     */
    public function scopeVisiblePour(Builder $query, User $user): void
    {
        if ($user->estAdmin()) {
            return;
        }
        $query->where(fn (Builder $q) => $q
            ->where('expediteur_id', $user->id)
            ->orWhere('destinataire_id', $user->id)
            ->orWhere('demande_par', $user->id));
    }

    /** @param  Builder<Transfert>  $query */
    public function scopeEnAttente(Builder $query): void
    {
        $query->where('statut', StatutTransfert::EnAttente->value);
    }
}
