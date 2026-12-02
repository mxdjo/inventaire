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
            // Tous les comptes de coordination (responsable, adjoint, membre) ont ce rôle.
            self::Responsable => 'Utilisateur',
        };
    }
}
