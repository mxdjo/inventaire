<?php

namespace App\Enums;

/** Statut d'un article lors d'un inventaire (justification ou vérification). */
enum StatutConstat: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Endommage = 'endommage';

    public function libelle(): string
    {
        return match ($this) {
            self::Present => 'Présent',
            self::Absent => 'Absent',
            self::Endommage => 'Endommagé',
        };
    }
}
