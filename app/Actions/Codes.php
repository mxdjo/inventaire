<?php

namespace App\Actions;

use App\Models\Materiel;
use App\Models\User;
use App\Services\Codes\CodeGenerator;
use Illuminate\Auth\Access\AuthorizationException;

class Codes
{
    public function __construct(private CodeGenerator $generateur) {}

    /**
     * Génération en masse des codes manquants (administrateur), du plus
     * ancien au plus récent. Chaque attribution est journalisée.
     *
     * @return int Nombre de codes générés.
     */
    public function genererManquants(User $acteur, ?int $centreId = null): int
    {
        if (! $acteur->estAdmin()) {
            throw new AuthorizationException;
        }

        $n = 0;
        Materiel::whereNull('code')
            ->when($centreId, fn ($q) => $q->where('centre_id', $centreId))
            ->orderBy('created_at')->orderBy('id')
            ->select('id')
            ->chunkById(200, function ($paquet) use ($acteur, &$n) {
                foreach ($paquet as $m) {
                    $this->generateur->attribuer($m, $acteur);
                    $n++;
                }
            });

        return $n;
    }
}
