<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Models\Coordination;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class Coordinations
{
    public function __construct(private Journal $journal) {}

    /** Seuls les administrateurs créent les coordinations. */
    public function creer(User $acteur, string $nom): Coordination
    {
        if (! $acteur->estAdmin()) {
            throw new AuthorizationException;
        }

        $nom = trim(preg_replace('/\s+/', ' ', $nom));
        Validator::make(['nom' => $nom], [
            'nom' => ['required', 'string', 'max:120', Rule::unique('coordinations', 'nom')],
        ], ['nom.unique' => 'Cette coordination existe déjà.'], ['nom' => 'nom de la coordination'])->validate();

        return DB::transaction(function () use ($acteur, $nom) {
            $coordination = Coordination::create(['nom' => $nom, 'created_by' => $acteur->id]);
            $this->journal->enregistrer(ActionJournal::CoordinationCreee, $nom, acteur: $acteur);

            return $coordination;
        });
    }
}
