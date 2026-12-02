<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Models\Centre;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class Centres
{
    public function __construct(private Journal $journal) {}

    /** @param  array<string, mixed>  $donnees */
    public function creer(User $acteur, array $donnees): Centre
    {
        Gate::forUser($acteur)->authorize('create', Centre::class);

        $donnees = [
            'nom' => trim($donnees['nom'] ?? ''),
            'code_court' => mb_strtoupper(trim($donnees['code_court'] ?? '')),
        ];
        Validator::make($donnees, [
            'nom' => ['required', 'string', 'max:120', Rule::unique('centres', 'nom')],
            'code_court' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/', Rule::unique('centres', 'code_court')],
        ], [
            'nom.unique' => 'Ce centre existe déjà.',
            'code_court.regex' => 'Le code court ne contient que des lettres majuscules sans accent et des chiffres (ex. PALM).',
            'code_court.unique' => 'Ce code court est déjà utilisé par un autre centre.',
        ], ['code_court' => 'code court'])->validate();

        return DB::transaction(function () use ($acteur, $donnees) {
            $centre = Centre::create([...$donnees, 'created_by' => $acteur->id]);
            $this->journal->enregistrer(ActionJournal::CentreCree, "{$centre->nom} ({$centre->code_court})", acteur: $acteur);

            return $centre;
        });
    }
}
