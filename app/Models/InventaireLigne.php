<?php

namespace App\Models;

use App\Enums\Etat;
use App\Enums\StatutConstat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ligne d'inventaire : justification, vérification, et copie figée de
 * l'article écrite à la clôture (le rapport d'un inventaire clos ne lit
 * que cette copie).
 *
 * @property int $id
 * @property int $inventaire_id
 * @property int $materiel_id
 * @property StatutConstat|null $justification_statut
 * @property string|null $justification_commentaire
 * @property int|null $justifie_par
 * @property Carbon|null $justifie_at
 * @property StatutConstat|null $verification_statut
 * @property Etat|null $verification_etat
 * @property string|null $verification_commentaire
 * @property int|null $verifie_par
 * @property Carbon|null $verifie_at
 * @property bool $ecart
 * @property string|null $fige_code
 * @property string|null $fige_centre
 * @property string|null $fige_type
 * @property string|null $fige_designation
 * @property string|null $fige_emplacement
 * @property string|null $fige_responsable_nom
 * @property int|null $fige_quantite
 * @property string|null $fige_etat
 * @property bool $fige_supprime
 * @property-read Inventaire $inventaire
 * @property-read Materiel $materiel
 * @property-read User|null $justifiePar
 * @property-read User|null $verifiePar
 */
class InventaireLigne extends Model
{
    protected $guarded = ['id', 'ecart'];

    protected function casts(): array
    {
        return [
            'justification_statut' => StatutConstat::class,
            'verification_statut' => StatutConstat::class,
            'verification_etat' => Etat::class,
            'justifie_at' => 'datetime',
            'verifie_at' => 'datetime',
            'ecart' => 'boolean',
            'fige_supprime' => 'boolean',
            'fige_date_acquisition' => 'date',
            'fige_at' => 'datetime',
        ];
    }

    public function inventaire(): BelongsTo
    {
        return $this->belongsTo(Inventaire::class);
    }

    public function materiel(): BelongsTo
    {
        return $this->belongsTo(Materiel::class)->withTrashed();
    }

    public function justifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'justifie_par')->withTrashed();
    }

    public function verifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifie_par')->withTrashed();
    }

    /** Résultat du rapport : Conforme, Anomalie ou Non vérifié. */
    public function resultat(): string
    {
        if ($this->verification_statut === null) {
            return 'Non vérifié';
        }

        return $this->verification_statut !== StatutConstat::Present || ! $this->verification_etat?->enService()
            ? 'Anomalie'
            : 'Conforme';
    }
}
