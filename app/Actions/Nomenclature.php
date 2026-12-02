<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Models\Categorie;
use App\Models\SousCategorie;
use App\Models\User;
use App\Services\Codes\Abreviation;
use App\Services\Journal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Catégories et sous-catégories (types d'articles), réservées aux administrateurs.
 * Un code validé n'est jamais modifié ni réutilisé (fiche de codification, § 3.1) :
 * on ne peut que les ajouter.
 */
class Nomenclature
{
    public function __construct(private Journal $journal) {}

    public function creerCategorie(User $acteur, string $nom, ?string $code = null): Categorie
    {
        [$nom, $code] = $this->valider($acteur, 'categories', $nom, $code);

        return DB::transaction(function () use ($acteur, $nom, $code) {
            $c = Categorie::create(['nom' => $nom, 'code' => $code, 'created_by' => $acteur->id]);
            $this->journal->enregistrer(ActionJournal::CategorieCreee, "{$code} = {$nom}", acteur: $acteur);

            return $c;
        });
    }

    public function creerSousCategorie(User $acteur, string $nom, ?string $code = null, ?int $categorieId = null): SousCategorie
    {
        [$nom, $code] = $this->valider($acteur, 'sous_categories', $nom, $code);
        if ($categorieId && ! Categorie::whereKey($categorieId)->exists()) {
            $categorieId = null;
        }

        return DB::transaction(function () use ($acteur, $nom, $code, $categorieId) {
            $s = SousCategorie::create(['nom' => $nom, 'code' => $code, 'categorie_id' => $categorieId, 'created_by' => $acteur->id]);
            $this->journal->enregistrer(ActionJournal::SousCategorieCreee, "{$code} = {$nom}", acteur: $acteur);

            return $s;
        });
    }

    /** Code proposé pour un nouveau terme, libre dans sa liste. */
    public static function proposer(string $table, string $nom): string
    {
        return Abreviation::proposer($nom, DB::table($table)->pluck('code')->all());
    }

    /** @return array{0: string, 1: string} */
    private function valider(User $acteur, string $table, string $nom, ?string $code): array
    {
        if (! $acteur->estAdmin()) {
            throw new AuthorizationException;
        }
        $nom = trim(preg_replace('/\s+/u', ' ', $nom));
        $code = mb_strtoupper(trim((string) $code)) ?: self::proposer($table, $nom);

        Validator::make(['nom' => $nom, 'code' => $code], [
            'nom' => ['required', 'string', 'max:120', Rule::unique($table, 'nom')],
            'code' => ['required', 'regex:/^[A-Z0-9]{3}$/', Rule::unique($table, 'code')],
        ], [
            'nom.unique' => 'Ce nom existe déjà.',
            'code.regex' => 'Le code compte exactement 3 lettres majuscules (ou chiffres), sans accent.',
            'code.unique' => 'Ce code est déjà utilisé : choisissez-en un autre.',
        ])->validate();

        return [$nom, $code];
    }
}
