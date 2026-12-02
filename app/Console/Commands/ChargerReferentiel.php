<?php

namespace App\Console\Commands;

use App\Models\Categorie;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\SousCategorie;
use App\Services\Codes\Abreviation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Charge le référentiel (database/data/referentiel.php) : centres, emplacements
 * et leurs codes, catégories, sous-catégories. Ne supprime ni ne renomme rien ;
 * peut être relancé sans risque (seul ce qui manque est ajouté).
 */
class ChargerReferentiel extends Command
{
    protected $signature = 'eck:referentiel';

    protected $description = 'Ajoute les centres, emplacements, catégories et sous-catégories de référence manquants';

    /** @var array<string, int> */
    private array $compte = [];

    public function handle(): int
    {
        $this->compte = ['centres' => 0, 'emplacements' => 0, 'catégories' => 0, 'sous-catégories' => 0];
        $donnees = require database_path('data/referentiel.php');

        DB::transaction(function () use ($donnees) {
            $this->centres($donnees['centres']);
            $this->emplacements($donnees['emplacements']);
            $this->categories($donnees['categories']);
            $this->sousCategories($donnees['sous_categories']);
        });

        $this->info(collect($this->compte)->map(fn ($n, $quoi) => "{$n} {$quoi}")->implode(', ').' ajouté(s).');

        return self::SUCCESS;
    }

    /** @param  array<int, array{0: string, 1: string}>  $centres */
    private function centres(array $centres): void
    {
        foreach ($centres as [$nom, $code]) {
            if (! $this->trouverCentre($nom)) {
                Centre::create(['nom' => $nom, 'code_court' => $this->libre($code, fn ($c) => Centre::where('code_court', $c)->exists())]);
                $this->compte['centres']++;
            }
        }
    }

    /**
     * Crée les emplacements manquants et leur donne le code de la fiche. Si ce code
     * est déjà porté par un autre emplacement du centre, celui-ci reçoit un code libre.
     *
     * @param  array<string, array<string, string>>  $parCentre
     */
    private function emplacements(array $parCentre): void
    {
        foreach ($parCentre as $nomCentre => $emplacements) {
            $centre = $this->trouverCentre($nomCentre);
            $codesFiche = array_values($emplacements);

            foreach ($emplacements as $nom => $code) {
                $e = Emplacement::where('centre_id', $centre->id)->where('nom', $nom)->first();
                if ($e && $e->code === $code) {
                    continue;
                }

                $occupant = Emplacement::where('centre_id', $centre->id)->where('code', $code)->first();
                if ($occupant && $occupant->id !== $e?->id) {
                    $pris = Emplacement::where('centre_id', $centre->id)->pluck('code')->merge($codesFiche)->all();
                    $occupant->update(['code' => Abreviation::proposer($occupant->nom, $pris)]);
                }

                if ($e) {
                    $e->update(['code' => $code]);
                } else {
                    Emplacement::create(['centre_id' => $centre->id, 'nom' => $nom, 'code' => $code]);
                    $this->compte['emplacements']++;
                }
            }
        }
    }

    /** @param  array<string, string>  $categories */
    private function categories(array $categories): void
    {
        foreach ($categories as $code => $nom) {
            if (! Categorie::where('code', $code)->orWhere('nom', $nom)->exists()) {
                Categorie::create(['code' => $code, 'nom' => $nom]);
                $this->compte['catégories']++;
            }
        }
    }

    /** @param  array<int, array{0: string, 1: string, 2: string|null}>  $sousCategories */
    private function sousCategories(array $sousCategories): void
    {
        foreach ($sousCategories as [$code, $nom, $categorie]) {
            if (! SousCategorie::where('code', $code)->orWhere('nom', $nom)->exists()) {
                SousCategorie::create([
                    'code' => $code,
                    'nom' => $nom,
                    'categorie_id' => $categorie ? Categorie::where('code', $categorie)->value('id') : null,
                ]);
                $this->compte['sous-catégories']++;
            }
        }
    }

    private function trouverCentre(string $nom): ?Centre
    {
        return Centre::whereRaw("lower(unaccent(replace(nom, '’', ''''))) = lower(unaccent(?))", [$nom])->first();
    }

    /** Code demandé, ou suivi d'un chiffre s'il est déjà pris. */
    private function libre(string $code, callable $estPris): string
    {
        $candidat = $code;
        for ($i = 2; $estPris($candidat); $i++) {
            $candidat = $code.$i;
        }

        return $candidat;
    }
}
