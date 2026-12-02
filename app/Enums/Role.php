<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Responsable = 'responsable';

    public function libelle(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Responsable => 'Responsable de coordination',
        };
    }
}
