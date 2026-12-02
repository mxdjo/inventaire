<?php

namespace App\Enums;

enum Etat: string
{
    case Bon = 'bon';
    case PasBon = 'pas_bon';

    public function libelle(): string
    {
        return match ($this) {
            self::Bon => 'Bon',
            self::PasBon => 'Pas bon',
        };
    }

    public function inverse(): self
    {
        return $this === self::Bon ? self::PasBon : self::Bon;
    }
}
