<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Emplacements (salles, bureaux…) d'un centre. Gérés par les administrateurs. */
class Emplacements
{
    public function __construct(private Journal $journal) {}

    /** Sans code, un code de 3 lettres libre dans le centre est proposé automatiquement. */
    public function creer(User $acteur, Centre $centre, string $nom, ?string $code = null): Emplacement
    {
        $this->autoriser($acteur);
        $nom = $this->valider($nom, $centre->id);
        $code = mb_strtoupper(trim((string) $code)) ?: null;
        if ($code !== null) {
            Validator::make(['code' => $code], [
                'code' => ['regex:/^[A-Z0-9]{3}$/', Rule::unique('emplacements', 'code')->where('centre_id', $centre->id)],
            ], [
                'code.regex' => 'Le code compte exactement 3 lettres majuscules (ou chiffres), sans accent.',
                'code.unique' => 'Ce code est déjà utilisé dans ce centre.',
            ])->validate();
        }

        return DB::transaction(function () use ($acteur, $centre, $nom, $code) {
            $emplacement = Emplacement::create(['centre_id' => $centre->id, 'nom' => $nom, 'code' => $code, 'created_by' => $acteur->id]);
            $this->journal->enregistrer(ActionJournal::EmplacementCree, "{$centre->nom} : {$nom} ({$emplacement->code})", acteur: $acteur);

            return $emplacement;
        });
    }

    public function renommer(User $acteur, Emplacement $emplacement, string $nom): void
    {
        $this->autoriser($acteur);
        $nom = $this->valider($nom, $emplacement->centre_id, $emplacement->id);
        if ($nom === $emplacement->nom) {
            return;
        }

        DB::transaction(function () use ($acteur, $emplacement, $nom) {
            $ancien = $emplacement->nom;
            $emplacement->update(['nom' => $nom]);
            $this->journal->enregistrer(ActionJournal::EmplacementModifie, "{$emplacement->centre->nom} : {$ancien} → {$nom}", acteur: $acteur);
        });
    }

    private function autoriser(User $acteur): void
    {
        if (! $acteur->estAdmin()) {
            throw new AuthorizationException;
        }
    }

    /** Nom nettoyé (espaces), unique dans le centre. */
    private function valider(string $nom, int $centreId, ?int $sauf = null): string
    {
        $nom = trim(preg_replace('/\s+/u', ' ', $nom));
        Validator::make(['nom' => $nom], [
            'nom' => ['required', 'string', 'max:150', Rule::unique('emplacements', 'nom')->where('centre_id', $centreId)->ignore($sauf)],
        ], ['nom.unique' => 'Cet emplacement existe déjà dans ce centre.'], ['nom' => 'nom de l’emplacement'])->validate();

        return $nom;
    }
}
