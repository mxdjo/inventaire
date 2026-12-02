<?php

namespace App\Enums;

/**
 * État physique d'un article. Liste consolidée à partir de la liste de terrain :
 *   Neuf · Bon (bon, assez bon, acceptable, utilisable) · Usé (moyen, usé, vieillissant,
 *   ancienne version) · Abîmé (mauvais, abîmé, défectueux) · En panne · Hors service
 *   (hors usage, hors série) · À vérifier.
 * « Amorti » est une notion comptable, pas un état : il n'en fait pas partie.
 *
 * Deux groupes servent aux règles (alertes, anomalies d'inventaire, tableau de bord) :
 *  - en service : Neuf, Bon, Usé ;
 *  - à traiter  : Abîmé, En panne, Hors service, À vérifier.
 */
enum Etat: string
{
    case Neuf = 'neuf';
    case Bon = 'bon';
    case Use = 'use';
    case Abime = 'abime';
    case EnPanne = 'en_panne';
    case HorsService = 'hors_service';
    case AVerifier = 'a_verifier';

    /** Ancienne valeur (avant la liste détaillée), conservée pour les inventaires gelés. Jamais proposée. */
    case PasBon = 'pas_bon';

    public function libelle(): string
    {
        return match ($this) {
            self::Neuf => 'Neuf',
            self::Bon => 'Bon',
            self::Use => 'Usé',
            self::Abime => 'Abîmé',
            self::EnPanne => 'En panne',
            self::HorsService => 'Hors service',
            self::AVerifier => 'À vérifier',
            self::PasBon => 'Pas bon',
        };
    }

    public function enService(): bool
    {
        return in_array($this, [self::Neuf, self::Bon, self::Use], true);
    }

    /** États proposés dans les formulaires, dans l'ordre. */
    public static function choix(): array
    {
        return [self::Neuf, self::Bon, self::Use, self::Abime, self::EnPanne, self::HorsService, self::AVerifier];
    }

    /** @return array<int, string> Valeurs du groupe « à traiter » (pour les requêtes). */
    public static function valeursATraiter(): array
    {
        return [self::Abime->value, self::EnPanne->value, self::HorsService->value, self::AVerifier->value, self::PasBon->value];
    }
}
