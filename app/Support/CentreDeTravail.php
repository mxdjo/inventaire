<?php

namespace App\Support;

use App\Models\Centre;

/**
 * Centre ECK dans lequel travaille l'administrateur. Choisi une fois par
 * session (PATRIMOINE.md §5) ; un bouton en haut à droite permet d'en changer.
 */
class CentreDeTravail
{
    private const CLE = 'centre_de_travail';

    public static function actuel(): ?Centre
    {
        $id = session(self::CLE);

        return $id ? Centre::find($id) : null;
    }

    public static function definir(Centre $centre): void
    {
        session([self::CLE => $centre->id]);
    }

    public static function oublier(): void
    {
        session()->forget(self::CLE);
    }
}
