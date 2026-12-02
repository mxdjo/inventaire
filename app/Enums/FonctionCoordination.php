<?php

namespace App\Enums;

/** Fonction d'un utilisateur dans sa coordination (informative : mêmes droits pour tous). */
enum FonctionCoordination: string
{
    case Responsable = 'responsable';
    case Adjoint = 'adjoint';
    case Membre = 'membre';

    public function libelle(): string
    {
        return match ($this) {
            self::Responsable => 'Responsable de coordination',
            self::Adjoint => 'Adjoint(e)',
            self::Membre => 'Membre',
        };
    }
}
