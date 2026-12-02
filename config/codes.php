<?php

/*
| Nomenclature des codes de matériel.
|
| MOTIF PROVISOIRE, en attendant la nomenclature de Mario. Pour la changer,
| il suffit de modifier ce fichier (ou les variables CODES_* du .env).
|
| Éléments disponibles dans le motif :
|   {CENTRE}  code court du centre (ex. PALM)
|   {TYPE}    abréviation du type (voir « types » ci-dessous)
|   {ANNEE}   année d'acquisition (ou d'enregistrement à défaut), 4 chiffres
|   {SEQ}     numéro séquentiel, complété par des zéros (voir « longueur_sequence »)
*/

return [
    'motif' => env('CODES_MOTIF', '{CENTRE}-{TYPE}-{SEQ}'),

    'longueur_sequence' => (int) env('CODES_LONGUEUR_SEQUENCE', 4),

    'types' => [
        'mobilier' => 'MOB',
        'immobilier' => 'IMM',
    ],

    /*
    | Portée du compteur : chaque combinaison a sa propre numérotation.
    | Valeurs possibles, combinables : centre, type, annee. Liste vide = compteur global.
    */
    'compteur_par' => ['centre', 'type'],

    /*
    | Attribution automatique à l'enregistrement. Désactivée tant que la
    | nomenclature n'est pas validée (génération en masse par un administrateur).
    */
    'auto_a_la_creation' => (bool) env('CODES_AUTO', false),
];
