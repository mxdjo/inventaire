<?php

namespace App\Services\Codes;

use App\Enums\ActionJournal;
use App\Enums\TypeMateriel;
use App\Models\Materiel;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Support\Facades\DB;

/**
 * Attribue les codes selon la fiche de codification (voir config/codes.php).
 *
 * Unicité garantie par :
 *  - un compteur par début de code, incrémenté atomiquement en base
 *    (INSERT … ON CONFLICT … RETURNING) : deux saisies simultanées ne reçoivent
 *    jamais le même numéro ;
 *  - la contrainte UNIQUE sur materiels.code ;
 *  - un numéro n'est jamais réutilisé, même après suppression ou changement de centre.
 */
class CodeGenerator
{
    public function __construct(private Journal $journal) {}

    /**
     * Début du code (tout ce qui précède le numéro), ou null s'il manque une information
     * (catégorie, sous-catégorie ou emplacement pour du mobilier).
     */
    public function radical(Materiel $m): ?string
    {
        $m->loadMissing('centre', 'categorie', 'sousCategorie', 'emplacement');
        $sep = config('codes.separateur', '-');

        if ($m->type === TypeMateriel::Immobilier) {
            return config('codes.prefixe_immobilier', 'IMMO').$sep.$m->centre->code_court;
        }
        if (! $m->categorie || ! $m->sousCategorie || ! $m->emplacement) {
            return null;
        }

        return implode($sep, [$m->categorie->code, $m->sousCategorie->code, $m->centre->code_court, $m->emplacement->code]);
    }

    /** Attribue un code à l'article s'il n'en a pas. Renvoie le code, ou null si l'article est incomplet. */
    public function attribuer(Materiel $materiel, User $acteur): ?string
    {
        return DB::transaction(function () use ($materiel, $acteur) {
            $materiel = Materiel::withTrashed()->lockForUpdate()->findOrFail($materiel->id);
            if ($materiel->code) {
                return $materiel->code;
            }
            $code = $this->nouveauCode($materiel);
            if ($code === null) {
                return null;
            }

            $materiel->update(['code' => $code]);
            $this->journal->enregistrer(ActionJournal::Code, "Code attribué : {$code}", $materiel, $materiel->responsable, acteur: $acteur);

            return $code;
        });
    }

    /**
     * Nouveau code après un changement de centre : l'ancien est conservé dans
     * « anciens_codes » (il reste cherchable) et n'est jamais réattribué.
     */
    public function recoder(Materiel $materiel): ?string
    {
        $code = $this->nouveauCode($materiel);
        if ($code === null) {
            return null;
        }
        if ($materiel->code) {
            $materiel->anciens_codes = [...($materiel->anciens_codes ?? []), $materiel->code];
        }
        $materiel->code = $code;
        $materiel->save();

        return $code;
    }

    /** Exemple de code pour un article (aperçu, sans consommer de numéro). */
    public function apercu(Materiel $materiel): ?string
    {
        $radical = $this->radical($materiel);

        return $radical ? $radical.config('codes.separateur', '-').str_pad('1', (int) config('codes.longueur_sequence', 3), '0', STR_PAD_LEFT) : null;
    }

    private function nouveauCode(Materiel $materiel): ?string
    {
        $radical = $this->radical($materiel);
        if ($radical === null) {
            return null;
        }

        do {
            $code = $radical.config('codes.separateur', '-').str_pad((string) $this->numeroSuivant($radical), (int) config('codes.longueur_sequence', 3), '0', STR_PAD_LEFT);
        } while (Materiel::withTrashed()->where('code', $code)->orWhereRaw('anciens_codes @> ?::jsonb', [json_encode([$code])])->exists());

        return $code;
    }

    private function numeroSuivant(string $radical): int
    {
        $ligne = DB::selectOne(
            'INSERT INTO code_compteurs (cle, dernier_numero, created_at, updated_at) VALUES (?, 1, now(), now())
             ON CONFLICT (cle) DO UPDATE SET dernier_numero = code_compteurs.dernier_numero + 1, updated_at = now()
             RETURNING dernier_numero',
            [$radical],
        );

        return (int) $ligne->dernier_numero;
    }
}
