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
     * Attribue un code aux articles qui n'en ont pas (administrateur), du plus ancien
     * au plus récent. Les articles incomplets (catégorie, sous-catégorie ou emplacement
     * manquant pour du mobilier) sont ignorés et comptés.
     *
     * @return array{0: int, 1: int} [codes générés, articles incomplets]
     */
    public function genererManquants(User $acteur, ?int $centreId = null): array
    {
        if (! $acteur->estAdmin()) {
            throw new AuthorizationException;
        }

        $generes = 0;
        $incomplets = 0;
        Materiel::whereNull('code')
            ->when($centreId, fn ($q) => $q->where('centre_id', $centreId))
            ->orderBy('created_at')->orderBy('id')
            ->chunkById(200, function ($paquet) use ($acteur, &$generes, &$incomplets) {
                foreach ($paquet as $m) {
                    $this->generateur->attribuer($m, $acteur) ? $generes++ : $incomplets++;
                }
            });

        return [$generes, $incomplets];
    }
}
