<?php

/*
 * Référentiel initial : centres ECK (liste « Localité ») et emplacements du
 * Centre ECK de la Palmeraie. Chargé par « php artisan eck:referentiel ».
 * Orthographe corrigée (accents, élisions) ; modifiable ensuite dans l'application.
 */
return [
    'centres' => [
        ['Centre ECK d\'Abobo-Anyama', 'ABOB'],
        ['Centre ECK d\'Adjamé', 'ADJA'],
        ['Centre ECK d\'Adzopé', 'ADZO'],
        ['Centre ECK de Béoumi', 'BEOU'],
        ['Centre ECK de Bingerville', 'BING'],
        ['Centre ECK de Bondoukou', 'BOND'],
        ['Centre ECK de Bouaflé', 'BFLE'],
        ['Centre ECK de Bouaké', 'BOUA'],
        ['Centre ECK de Cocody', 'COCO'],
        ['Centre ECK de Divo', 'DIVO'],
        ['Centre ECK de Gagnoa', 'GAGN'],
        ['Centre ECK de la Palmeraie', 'PALM'],
        ['Centre ECK de Man', 'MAN'],
        ['Centre ECK d\'Oumé', 'OUME'],
        ['Centre ECK de Port-Bouët', 'PBOU'],
        ['Centre ECK de San-Pédro', 'SPED'],
        ['Centre ECK de Sassandra', 'SASS'],
        ['Centre ECK de Soubré', 'SOUB'],
        ['Centre ECK de Yopougon', 'YOPO'],
        ['Centre ECK d\'Issia', 'ISSI'],
        ['Centre ECK de Korhogo', 'KORH'],
        ['Centre ECK de Bonoua', 'BONO'],
        ['Centre ECK d\'Abidjan Sud', 'ABSU'],
        ['Centre ECK de Yamoussoukro', 'YAMO'],
        ['Centre ECK d\'Abengourou', 'ABEN'],
    ],

    'emplacements' => [
        'Centre ECK de la Palmeraie' => [
            'À l\'entrée du centre ECK', 'Accueil Bureau RESA', 'Appatam Kata Daki', 'Appatam Lai Tsi', 'Appatam Rebazar',
            'Appatam Towart Managi', 'Armoires - couloir PBEX', 'Bureau', 'Bureau Adhésion - Courrier', 'Bureau Arrière-scène',
            'Bureau des classes', 'Bureau Informatique', 'Bureau Livre & Matériel ECK', 'Bureau PBEX', 'Bureau reprographie',
            'Bureau RESA', 'Bureau Salle de conférence', 'Bureau Secrétariat PBEX', 'Bureau Secrétariat RESA', 'Bureau Vahana',
            'Congrès', 'Cour', 'Derrière le conteneur', 'Magasin', 'Salle de réunion RESA', 'Salle DSS-2', 'Salle Wah Z',
            'Salle Wah Z (Bureau à droite)', 'Scène', 'Service finance', 'Sonorisation',
        ],
    ],
];
