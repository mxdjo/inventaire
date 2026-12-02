<?php

namespace App\Console\Commands;

use App\Models\Centre;
use App\Models\Emplacement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Charge le référentiel initial (centres, emplacements). Sans effet sur ce qui
 * existe déjà : un centre est reconnu par son nom, sans tenir compte des accents
 * ni de la casse ; il n'est jamais renommé.
 */
class ChargerReferentiel extends Command
{
    protected $signature = 'eck:referentiel';

    protected $description = 'Ajoute les centres ECK et les emplacements de référence manquants';

    public function handle(): int
    {
        $donnees = require database_path('data/referentiel.php');
        $centresAjoutes = 0;
        $emplacementsAjoutes = 0;

        DB::transaction(function () use ($donnees, &$centresAjoutes, &$emplacementsAjoutes) {
            foreach ($donnees['centres'] as [$nom, $code]) {
                if ($this->trouver($nom)) {
                    continue;
                }
                Centre::create(['nom' => $nom, 'code_court' => $this->codeLibre($code)]);
                $centresAjoutes++;
            }

            foreach ($donnees['emplacements'] as $nomCentre => $emplacements) {
                $centre = $this->trouver($nomCentre);
                foreach ($emplacements as $nom) {
                    $e = Emplacement::firstOrCreate(['centre_id' => $centre->id, 'nom' => $nom]);
                    $emplacementsAjoutes += $e->wasRecentlyCreated ? 1 : 0;
                }
            }
        });

        $this->info("{$centresAjoutes} centre(s) et {$emplacementsAjoutes} emplacement(s) ajouté(s).");

        return self::SUCCESS;
    }

    private function trouver(string $nom): ?Centre
    {
        return Centre::whereRaw("lower(unaccent(replace(nom, '’', ''''))) = lower(unaccent(?))", [$nom])->first();
    }

    /** Code court demandé, ou suivi d'un chiffre s'il est déjà pris. */
    private function codeLibre(string $code): string
    {
        $candidat = $code;
        for ($i = 2; Centre::where('code_court', $candidat)->exists(); $i++) {
            $candidat = $code.$i;
        }

        return $candidat;
    }
}
