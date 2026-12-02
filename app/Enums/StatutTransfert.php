<?php

namespace App\Enums;

enum StatutTransfert: string
{
    case EnAttente = 'en_attente';
    case Accepte = 'accepte';
    case Refuse = 'refuse';
    case Annule = 'annule';
    case Invalide = 'invalide';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Accepte => 'Accepté',
            self::Refuse => 'Refusé',
            self::Annule => 'Annulé',
            self::Invalide => 'Invalidé',
        };
    }
}
