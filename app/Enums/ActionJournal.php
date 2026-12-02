<?php

namespace App\Enums;

/**
 * Actions enregistrées dans le journal. La valeur est le libellé affiché
 * et exporté, ce qui rend le journal lisible et cherchable tel quel.
 */
enum ActionJournal: string
{
    // Comptes et centres
    case CompteCree = 'Compte créé';
    case CompteModifie = 'Compte modifié';
    case CompteDesactive = 'Compte désactivé';
    case CompteReactive = 'Compte réactivé';
    case CompteSupprime = 'Compte supprimé';
    case MotDePasseReinitialise = 'Mot de passe réinitialisé';
    case MotDePasseChange = 'Mot de passe changé';
    case CentreCree = 'Centre créé';
    case CentreModifie = 'Centre modifié';
    case EmplacementCree = 'Emplacement créé';
    case EmplacementModifie = 'Emplacement modifié';
    case CoordinationCreee = 'Coordination créée';

    // Matériel
    case Creation = 'Création';
    case Renommage = 'Renommage';
    case Modification = 'Modification';
    case Etat = 'État';
    case Affectation = 'Affectation';
    case Suppression = 'Suppression';
    case Restauration = 'Restauration';
    case Code = 'Code';

    // Transferts
    case TransfertDemande = 'Transfert demandé';
    case TransfertAccepte = 'Transfert accepté';
    case TransfertRefuse = 'Transfert refusé';
    case TransfertAnnule = 'Transfert annulé';
    case TransfertInvalide = 'Transfert invalidé';

    // Inventaires
    case InventaireOuvert = 'Inventaire ouvert';
    case InventaireClos = 'Inventaire clôturé';
    case Justification = 'Justification';
    case Verification = 'Vérification';

    // Divers
    case Export = 'Export';
}
