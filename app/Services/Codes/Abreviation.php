<?php

namespace App\Services\Codes;

use Illuminate\Support\Str;

/**
 * Propose une abréviation de 3 lettres selon la fiche de codification (§ 3.1) :
 *  - un mot : ses 3 premières lettres (Table → TAB, Armoire → ARM) ;
 *  - deux mots : initiale + 2 premières lettres du second (Bureau Vahana → BVA) ;
 *  - trois mots ou plus : les initiales (Appatam Kata Daki → AKD), sans les petits mots ;
 *  - si le code est déjà pris : première lettre + consonnes marquantes (Tabouret → TBR),
 *    puis changement de la dernière lettre jusqu'à trouver un code libre.
 * Ce n'est qu'une proposition : l'administrateur peut la modifier.
 */
class Abreviation
{
    private const PETITS_MOTS = ['DE', 'DU', 'DES', 'LA', 'LE', 'LES', 'L', 'D', 'ET', 'A', 'AU', 'AUX', 'EN', 'POUR', 'SUR'];

    /** @param  array<int, string>  $pris  Codes déjà utilisés dans la même liste. */
    public static function proposer(string $nom, array $pris = [], int $longueur = 3): string
    {
        $pris = array_map('strtoupper', $pris);
        $mots = array_values(array_filter(
            preg_split('/[^A-Z0-9]+/', strtoupper(Str::ascii($nom))) ?: [],
            fn ($m) => $m !== '' && ! in_array($m, self::PETITS_MOTS, true),
        ));
        if (! $mots) {
            $mots = ['XXX'];
        }

        $candidats = [];
        if (count($mots) === 1) {
            $candidats[] = substr($mots[0], 0, $longueur);
        } elseif (count($mots) === 2) {
            $candidats[] = $mots[0][0].substr($mots[1], 0, $longueur - 1);
        } else {
            $candidats[] = implode('', array_map(fn ($m) => $m[0], array_slice($mots, 0, $longueur)));
        }
        // Variante : première lettre + consonnes marquantes du nom.
        $lettres = implode('', $mots);
        $consonnes = preg_replace('/[AEIOUY]/', '', substr($lettres, 1));
        $candidats[] = $lettres[0].substr($consonnes, 0, $longueur - 1);

        foreach ($candidats as $c) {
            $c = str_pad(substr($c, 0, $longueur), $longueur, 'X');
            if (! in_array($c, $pris, true)) {
                return $c;
            }
        }

        // Dernier recours : on change la dernière lettre (puis un chiffre).
        $base = substr(str_pad($candidats[0], $longueur, 'X'), 0, $longueur - 1);
        foreach (array_merge(range('A', 'Z'), range('2', '9')) as $fin) {
            if (! in_array($base.$fin, $pris, true)) {
                return $base.$fin;
            }
        }

        return $base.'0';
    }
}
