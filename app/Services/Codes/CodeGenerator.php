<?php

namespace App\Services\Codes;

use App\Enums\ActionJournal;
use App\Models\Materiel;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Support\Facades\DB;

/**
 * Génère les codes de matériel selon config/codes.php.
 *
 * Unicité garantie par :
 *  - un compteur incrémenté atomiquement en base (INSERT … ON CONFLICT … RETURNING),
 *    donc deux attributions simultanées ne reçoivent jamais le même numéro ;
 *  - la contrainte UNIQUE sur materiels.code ;
 *  - un saut au numéro suivant si un code existe déjà (ex. saisi à la main).
 */
class CodeGenerator
{
    public function __construct(private Journal $journal) {}

    /** Attribue un code à l'article s'il n'en a pas. Renvoie le code (existant ou nouveau). */
    public function attribuer(Materiel $materiel, User $acteur): string
    {
        return DB::transaction(function () use ($materiel, $acteur) {
            $materiel = Materiel::withTrashed()->with('centre')->lockForUpdate()->findOrFail($materiel->id);
            if ($materiel->code) {
                return $materiel->code;
            }

            do {
                $code = $this->formater($materiel, $this->numeroSuivant($materiel));
            } while (Materiel::withTrashed()->where('code', $code)->exists());

            $materiel->update(['code' => $code]);
            $this->journal->enregistrer(ActionJournal::Code, "Code attribué : {$code}", $materiel, $materiel->responsable, acteur: $acteur);

            return $code;
        });
    }

    public function formater(Materiel $materiel, int $numero): string
    {
        $remplacements = [
            '{CENTRE}' => $materiel->centre->code_court,
            '{TYPE}' => config('codes.types.'.$materiel->type->value, strtoupper($materiel->type->value)),
            '{ANNEE}' => $this->annee($materiel),
            '{SEQ}' => str_pad((string) $numero, (int) config('codes.longueur_sequence', 4), '0', STR_PAD_LEFT),
        ];

        return strtr((string) config('codes.motif'), $remplacements);
    }

    /** Exemple affiché aux administrateurs (aperçu de la nomenclature). */
    public function exemple(Materiel $materiel): string
    {
        return $this->formater($materiel, 1);
    }

    private function numeroSuivant(Materiel $materiel): int
    {
        $parties = [];
        foreach ((array) config('codes.compteur_par', []) as $portee) {
            $parties[] = match ($portee) {
                'centre' => 'centre:'.$materiel->centre_id,
                'type' => 'type:'.$materiel->type->value,
                'annee' => 'annee:'.$this->annee($materiel),
                default => throw new \InvalidArgumentException("Portée de compteur inconnue : {$portee}"),
            };
        }
        $cle = $parties ? implode('|', $parties) : 'global';

        $ligne = DB::selectOne(
            'INSERT INTO code_compteurs (cle, dernier_numero, created_at, updated_at) VALUES (?, 1, now(), now())
             ON CONFLICT (cle) DO UPDATE SET dernier_numero = code_compteurs.dernier_numero + 1, updated_at = now()
             RETURNING dernier_numero',
            [$cle],
        );

        return (int) $ligne->dernier_numero;
    }

    private function annee(Materiel $materiel): string
    {
        return ($materiel->date_acquisition ?? $materiel->created_at)->format('Y');
    }
}
