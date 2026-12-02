<?php

namespace App\Enums;

/**
 * Fonction d'un utilisateur (non administrateur).
 *  - Responsable de coordination, adjoint, membre : rattachés à une coordination.
 *  - Directeur local : rattaché à un centre.
 *  - Un membre peut être rattaché à une coordination ou à un centre (selon qui l'a créé).
 * Le responsable de coordination et le directeur local peuvent créer des membres.
 */
enum Fonction: string
{
    case Responsable = 'responsable';
    case Adjoint = 'adjoint';
    case Membre = 'membre';
    case DirecteurLocal = 'directeur_local';

    public function libelle(): string
    {
        return match ($this) {
            self::Responsable => 'Responsable de coordination',
            self::Adjoint => 'Adjoint(e)',
            self::Membre => 'Membre',
            self::DirecteurLocal => 'Directeur local',
        };
    }

    /** Peut créer et gérer des comptes membres (dans la limite de User::MAX_MEMBRES). */
    public function gereDesMembres(): bool
    {
        return in_array($this, [self::Responsable, self::DirecteurLocal], true);
    }

    /** Rattachement attendu : 'coordination', 'centre', ou 'les deux' (membre). */
    public function rattachement(): string
    {
        return match ($this) {
            self::Responsable, self::Adjoint => 'coordination',
            self::DirecteurLocal => 'centre',
            self::Membre => 'les deux',
        };
    }
}
