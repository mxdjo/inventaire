<?php

namespace App\Enums;

enum StatutInventaire: string
{
    case Ouvert = 'ouvert';
    case Clos = 'clos';

    public function libelle(): string
    {
        return match ($this) {
            self::Ouvert => 'En cours',
            self::Clos => 'Clôturé',
        };
    }
}
