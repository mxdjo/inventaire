<?php

/*
| Codification des actifs (fiche de procédure ECK Côte d'Ivoire).
|
|   Mobilier   : CATÉGORIE-SOUSCAT-LIEU-SALLE-NNN   ex. MOB-CHA-PALM-SWZ-002
|   Immobilier : IMMO-LIEU-NNN                       ex. IMMO-PALM-002
|
| LIEU = code court du centre, SALLE = code de l'emplacement. Le numéro repart
| à 001 pour chaque début de code. Le code est attribué à l'enregistrement et
| FIGÉ : il ne change que si l'article change de centre (l'ancien est conservé).
*/

return [
    'longueur_sequence' => 3,

    'prefixe_immobilier' => 'IMMO',

    'separateur' => '-',

    // Toujours actif : le format est fixé par la fiche de codification.
    'auto_a_la_creation' => true,
];
