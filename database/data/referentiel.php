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

    /*
     * Emplacements avec leur code de 3 lettres (fiche de codification, § 3.5).
     * Codes de la fiche quand le nom correspond ; proposés selon la règle sinon.
     */
    'emplacements' => [
        'Centre ECK de la Palmeraie' => [
            'À l\'entrée du centre ECK' => 'AEC', 'Accueil Bureau RESA' => 'ABR', 'Appatam Kata Daki' => 'AKD',
            'Appatam Lai Tsi' => 'ALT', 'Appatam Rebazar' => 'ARB', 'Appatam Towart Managi' => 'ATM',
            'Armoires - couloir PBEX' => 'ACP', 'Bureau' => 'BRX', 'Bureau Adhésion - Courrier' => 'BAC',
            'Bureau Arrière-scène' => 'BAS', 'Bureau des classes' => 'BDC', 'Bureau Informatique' => 'BIN',
            'Bureau Livre & Matériel ECK' => 'BLM', 'Bureau PBEX' => 'BPB', 'Bureau reprographie' => 'BRG',
            'Bureau RESA' => 'BRS', 'Bureau Salle de conférence' => 'BSC', 'Bureau Secrétariat PBEX' => 'BSP',
            'Bureau Secrétariat RESA' => 'BSR', 'Bureau Vahana' => 'BVA', 'Congrès' => 'CGR', 'Cour' => 'COU',
            'Derrière le conteneur' => 'DCT', 'Magasin' => 'MAG', 'Salle de réunion RESA' => 'SRR',
            'Salle DSS-2' => 'SD2', 'Salle Wah Z' => 'SWZ', 'Salle Wah Z (Bureau à droite)' => 'SWB',
            'Scène' => 'SCN', 'Service finance' => 'SFI', 'Sonorisation' => 'SON',
        ],
    ],

    /*
     * Catégories (bloc ABREV, § 3.2). Les dix catégories « Portrait de … » sont
     * regroupées en « Portraits » (le portrait précis va dans la désignation) ;
     * « Équipement informatique » et « Matériel informatique » en une seule (INF).
     */
    'categories' => [
        'ELM' => 'Électroménager', 'INF' => 'Matériel informatique', 'LVE' => 'Livres ECK',
        'BRQ' => 'Matériel bureautique', 'SON' => 'Matériel de la sono', 'VAH' => 'Matériel du Vahana',
        'MOB' => 'Mobilier', 'OUT' => 'Outils', 'PHO' => 'Photos ECK', 'POR' => 'Portraits',
        'SYM' => 'Symbole ECK', 'TBE' => 'Tableau ECK', 'DOC' => 'Documentation',
        'DEC' => 'Matériel de décoration', 'MAT' => 'Matériaux',
    ],

    /*
     * Sous-catégories (bloc SOUSCAT, § 3.3) : [code, nom, catégorie suggérée].
     * La catégorie n'est qu'une proposition à la saisie, modifiable.
     */
    'sous_categories' => [
        ['TAB', 'Table', 'MOB'], ['CHA', 'Chaise', 'MOB'], ['FAU', 'Fauteuil', 'MOB'], ['TBR', 'Tabouret', 'MOB'],
        ['BUR', 'Bureau (meuble)', 'MOB'], ['ARM', 'Armoire', 'MOB'], ['PLC', 'Placard', 'MOB'], ['ETA', 'Étagère', 'MOB'],
        ['RCK', 'Rack', 'INF'], ['PUP', 'Pupitre', 'MOB'], ['CHV', 'Chevalet', 'BRQ'], ['PAN', 'Panneau', 'DEC'],
        ['TBL', 'Tableau', 'BRQ'], ['NAT', 'Natte', 'MOB'], ['LIT', 'Literie', 'MOB'], ['COL', 'Panier de collecte', 'MOB'],
        ['TEL', 'Écran de télévision', 'ELM'], ['STV', 'Support TV', 'MOB'], ['REM', 'Télécommande', 'ELM'],
        ['ECR', 'Écran informatique', 'INF'], ['EPR', 'Écran de projection', 'BRQ'], ['IMP', 'Imprimante', 'INF'],
        ['SWI', 'Switch réseau', 'INF'], ['CAB', 'Câble', 'INF'], ['STB', 'Régulateur / Stabilisateur', 'INF'],
        ['CAL', 'Calculatrice', 'BRQ'], ['DFB', 'Détecteur de faux billets', 'BRQ'], ['VEN', 'Ventilateur', 'ELM'],
        ['FON', 'Fontaine à eau', 'ELM'], ['REV', 'Réveil', 'ELM'], ['PSP', 'Pèse-personne', 'ELM'],
        ['AMP', 'Amplificateur', 'SON'], ['MIX', 'Table de mixage', 'SON'], ['EGA', 'Égaliseur', 'SON'],
        ['COM', 'Combo', 'SON'], ['BAF', 'Baffle', 'SON'], ['MIC', 'Micro', 'SON'], ['KMS', 'Kit micro sans fil', 'SON'],
        ['PIE', 'Pied', 'SON'], ['BAL', 'Balai', 'OUT'], ['BRS', 'Brosse', 'OUT'], ['RCL', 'Raclette', 'OUT'],
        ['PEL', 'Pelle', 'OUT'], ['PIO', 'Pioche', 'OUT'], ['HOU', 'Houe', 'OUT'], ['RAT', 'Râteau', 'OUT'],
        ['MAC', 'Machette', 'OUT'], ['LAM', 'Lame', 'OUT'], ['SEC', 'Sécateur', 'OUT'], ['BRT', 'Brouette', 'OUT'],
        ['SEA', 'Seau', 'OUT'], ['POU', 'Poubelle', 'OUT'], ['PQO', 'Pique-ordure', 'OUT'],
        ['ECH', 'Échelle / Escabeau', 'OUT'], ['BCH', 'Bâche', 'OUT'], ['LVR', 'Livre', 'LVE'],
        ['PDM', 'Photo du Maître', 'PHO'], ['PTE', 'Photo de temple', 'PHO'], ['SEN', 'Symbole encadré', 'SYM'],
        ['SLU', 'Symbole lumineux', 'SYM'], ['PMA', 'Portrait des Maîtres', 'POR'], ['POT', 'Poteau de décoration', 'DEC'],
        ['MTX', 'Matériaux', 'MAT'], ['CAI', 'Caisson lumineux', null], ['ENS', 'Enseigne lumineuse', null],
        ['PRJ', 'Projecteur solaire', null], ['DIV', 'Divers', null],
    ],
];
