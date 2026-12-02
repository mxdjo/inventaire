<?php

namespace App\Enums;

enum TypeMateriel: string
{
    case Mobilier = 'mobilier';
    case Immobilier = 'immobilier';

    public function libelle(): string
    {
        return match ($this) {
            self::Mobilier => 'Mobilier',
            self::Immobilier => 'Immobilier',
        };
    }
}
