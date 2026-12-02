<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Enums\Etat;
use App\Enums\TypeMateriel;
use App\Exceptions\RegleMetierException;
use App\Models\Affectation;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Materiel;
use App\Models\User;
use App\Services\Codes\CodeGenerator;
use App\Services\Journal;
use App\Services\Photos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Opérations sur le matériel. Chaque méthode vérifie les droits (Policy),
 * applique les règles métier dans une transaction et écrit au journal.
 */
class Materiels
{
    public function __construct(
        private Journal $journal,
        private Photos $photos,
    ) {}

    /** @return array<string, mixed> */
    public static function regles(): array
    {
        return [
            'type' => ['required', Rule::enum(TypeMateriel::class)],
            'designation' => ['required', 'string', 'max:255'],
            // Obligatoire pour le mobilier ; facultatif pour l'immobilier (bâtiment, forage…).
            'emplacement_id' => ['nullable', 'required_if:type,mobilier', 'integer', Rule::exists('emplacements', 'id')],
            'responsable_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('actif', true)->whereNull('deleted_at')],
            'quantite' => ['required', 'integer', 'min:1', 'max:100000'],
            'etat' => ['required', Rule::enum(Etat::class)],
            'observations' => ['nullable', 'string', 'max:5000'],
            'date_acquisition' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    /** @param  array<string, mixed>  $donnees */
    public function creer(User $acteur, Centre $centre, array $donnees, ?UploadedFile $photo = null): Materiel
    {
        Gate::forUser($acteur)->authorize('create', Materiel::class);

        $donnees = $this->nettoyer($donnees);
        $valides = Validator::make($donnees, self::regles(), self::messages(), self::attributs())->validate();
        $this->verifierEmplacement($valides['emplacement_id'] ?? null, $centre->id);

        $chemin = $photo ? $this->photos->enregistrer($photo) : null;

        try {
            return DB::transaction(function () use ($acteur, $centre, $valides, $chemin) {
                $materiel = Materiel::create([
                    ...$valides,
                    'centre_id' => $centre->id,
                    'photo_path' => $chemin,
                    'enregistre_par' => $acteur->id,
                ]);
                $materiel->refresh()->load('centre', 'responsable', 'emplacement');

                $responsable = $materiel->responsable;
                if ($responsable) {
                    Affectation::create([
                        'materiel_id' => $materiel->id,
                        'de_user_id' => null,
                        'a_user_id' => $responsable->id,
                        'effectue_par' => $acteur->id,
                        'origine' => 'creation',
                    ]);
                }

                $this->journal->enregistrer(
                    ActionJournal::Creation,
                    "Quantité {$materiel->quantite}".($materiel->nom_emplacement ? " · {$materiel->nom_emplacement}" : '').($responsable ? " · affecté à {$responsable->name}" : ''),
                    $materiel,
                    $responsable,
                    acteur: $acteur,
                );

                if (config('codes.auto_a_la_creation')) {
                    app(CodeGenerator::class)->attribuer($materiel, $acteur);
                    $materiel->refresh();
                }

                return $materiel;
            });
        } catch (\Throwable $e) {
            // Pas de photo orpheline si l'enregistrement échoue.
            $this->photos->supprimer($chemin);
            throw $e;
        }
    }

    /**
     * Renommage : administrateur seulement, et uniquement dans l'heure qui
     * suit le premier enregistrement. Au-delà, refus côté serveur.
     */
    public function renommer(User $acteur, Materiel $materiel, string $nouveau): void
    {
        Gate::forUser($acteur)->authorize('update', $materiel);

        $nouveau = trim($nouveau);
        Validator::make(['designation' => $nouveau], ['designation' => ['required', 'string', 'max:255']])->validate();

        DB::transaction(function () use ($acteur, $materiel, $nouveau) {
            $materiel = Materiel::lockForUpdate()->findOrFail($materiel->id);

            if (! $materiel->designationModifiable()) {
                throw new RegleMetierException('Délai d’une heure dépassé : la désignation ne peut plus être modifiée.');
            }
            if ($nouveau === $materiel->designation) {
                return;
            }

            $ancien = $materiel->designation;
            $materiel->update(['designation' => $nouveau]);

            $this->journal->enregistrer(
                ActionJournal::Renommage,
                "{$ancien} → {$nouveau}",
                $materiel,
                $materiel->responsable,
                donnees: ['designation' => ['avant' => $ancien, 'apres' => $nouveau]],
                acteur: $acteur,
            );
        });
    }

    /**
     * Correction des autres champs (administrateur). La désignation, l'état
     * et le responsable ont leurs propres règles et ne passent pas par ici.
     *
     * @param  array<string, mixed>  $donnees
     */
    public function modifier(User $acteur, Materiel $materiel, array $donnees, ?UploadedFile $photo = null): void
    {
        Gate::forUser($acteur)->authorize('update', $materiel);

        $champs = ['type', 'emplacement_id', 'quantite', 'observations', 'date_acquisition'];
        $donnees = array_intersect_key($this->nettoyer($donnees), array_flip($champs));
        $regles = array_intersect_key(self::regles(), $donnees);
        if (isset($regles['emplacement_id'])) {
            // Le type peut ne pas être modifié : la règle « obligatoire pour le mobilier » s'applique au type final.
            $donnees['type'] ??= $materiel->type->value;
            $regles['type'] = self::regles()['type'];
        }
        $valides = Validator::make($donnees, $regles, self::messages(), self::attributs())->validate();
        if (array_key_exists('emplacement_id', $valides)) {
            $this->verifierEmplacement($valides['emplacement_id'], $materiel->centre_id);
        }

        $chemin = $photo ? $this->photos->enregistrer($photo) : null;

        DB::transaction(function () use ($acteur, $materiel, $valides, $chemin) {
            $materiel = Materiel::lockForUpdate()->findOrFail($materiel->id);
            $anciennePhoto = $materiel->photo_path;

            $materiel->fill($valides);
            if ($chemin) {
                $materiel->photo_path = $chemin;
            }
            $modifs = [];
            foreach ($materiel->getDirty() as $champ => $valeur) {
                $avant = $materiel->getOriginal($champ);
                if ($champ === 'emplacement_id') {
                    // Noms plutôt qu'identifiants, pour un journal lisible.
                    $avant = $avant ? Emplacement::find($avant)?->nom : null;
                    $valeur = $valeur ? Emplacement::find($valeur)?->nom : null;
                }
                $modifs[$champ] = [
                    'avant' => $avant instanceof \BackedEnum ? $avant->value : ($avant instanceof \DateTimeInterface ? $avant->format('Y-m-d') : $avant),
                    'apres' => $valeur,
                ];
            }
            if (! $modifs) {
                return;
            }
            $materiel->save();

            $this->journal->enregistrer(
                ActionJournal::Modification,
                'Champs modifiés : '.implode(', ', array_map(fn ($c) => self::attributs()[$c] ?? $c, array_keys($modifs))),
                $materiel,
                $materiel->responsable,
                donnees: $modifs,
                acteur: $acteur,
            );

            if ($chemin) {
                DB::afterCommit(fn () => $this->photos->supprimer($anciennePhoto));
            }
        });
    }

    /**
     * Changement d'état. L'interface demande toujours une confirmation ;
     * côté serveur, l'état attendu protège contre un changement concurrent.
     * Un passage en « bon » par un responsable déclenche une alerte.
     */
    public function changerEtat(User $acteur, Materiel $materiel, Etat $nouveau, Etat $attendu): void
    {
        Gate::forUser($acteur)->authorize('changerEtat', $materiel);

        DB::transaction(function () use ($acteur, $materiel, $nouveau, $attendu) {
            $materiel = Materiel::lockForUpdate()->findOrFail($materiel->id);

            if ($materiel->etat !== $attendu) {
                throw new RegleMetierException('L’état de cet article a été modifié entre-temps. Vérifiez avant de recommencer.');
            }
            if ($materiel->etat === $nouveau) {
                return;
            }

            $this->appliquerEtat($acteur, $materiel, $nouveau);
        });
    }

    /** Applique un nouvel état et le journalise (utilisé aussi par les inventaires). */
    public function appliquerEtat(User $acteur, Materiel $materiel, Etat $nouveau, string $contexte = ''): void
    {
        $ancien = $materiel->etat;
        if ($ancien === $nouveau) {
            return;
        }
        $materiel->update(['etat' => $nouveau]);

        $this->journal->enregistrer(
            ActionJournal::Etat,
            mb_strtolower($ancien->libelle()).' → '.mb_strtolower($nouveau->libelle()).($contexte ? " ({$contexte})" : ''),
            $materiel,
            $materiel->responsable,
            // Alerte : un utilisateur remet en service un article qui était « à traiter ».
            alerte: ! $acteur->estAdmin() && ! $ancien->enService() && $nouveau->enService(),
            donnees: ['etat' => ['avant' => $ancien->value, 'apres' => $nouveau->value]],
            acteur: $acteur,
        );
    }

    /** Suppression logique (corbeille). Toujours signalée en alerte. */
    public function supprimer(User $acteur, Materiel $materiel, ?string $motif = null): void
    {
        Gate::forUser($acteur)->authorize('delete', $materiel);

        DB::transaction(function () use ($acteur, $materiel, $motif) {
            $materiel = Materiel::lockForUpdate()->findOrFail($materiel->id);
            $materiel->delete();
            app(Transferts::class)->invaliderEnAttente($materiel, 'Article supprimé', $acteur);

            $this->journal->enregistrer(
                ActionJournal::Suppression,
                'Article supprimé'.($motif ? " : {$motif}" : ''),
                $materiel,
                $materiel->responsable,
                alerte: true,
                acteur: $acteur,
            );
        });
    }

    public function restaurer(User $acteur, Materiel $materiel): void
    {
        Gate::forUser($acteur)->authorize('restore', $materiel);

        DB::transaction(function () use ($acteur, $materiel) {
            $materiel->restore();
            $this->journal->enregistrer(ActionJournal::Restauration, 'Article restauré depuis la corbeille', $materiel, $materiel->responsable, acteur: $acteur);
        });
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @return array<string, mixed>
     */
    private function nettoyer(array $donnees): array
    {
        foreach (['designation', 'observations'] as $champ) {
            if (isset($donnees[$champ]) && is_string($donnees[$champ])) {
                $donnees[$champ] = trim($donnees[$champ]);
            }
        }
        foreach (['responsable_id', 'emplacement_id', 'date_acquisition', 'observations'] as $champ) {
            if (array_key_exists($champ, $donnees) && $donnees[$champ] === '') {
                $donnees[$champ] = null;
            }
        }

        return $donnees;
    }

    /** L'emplacement doit appartenir au centre de l'article. */
    private function verifierEmplacement(mixed $emplacementId, int $centreId): void
    {
        if ($emplacementId && ! Emplacement::whereKey($emplacementId)->where('centre_id', $centreId)->exists()) {
            throw ValidationException::withMessages(['emplacement_id' => 'Cet emplacement n’appartient pas au centre de l’article.']);
        }
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return ['emplacement_id.required_if' => 'L’emplacement est obligatoire pour du mobilier.'];
    }

    /** @return array<string, string> */
    public static function attributs(): array
    {
        return [
            'type' => 'type',
            'designation' => 'désignation',
            'emplacement_id' => 'emplacement',
            'responsable_id' => 'responsable',
            'quantite' => 'quantité',
            'etat' => 'état',
            'observations' => 'observations',
            'date_acquisition' => 'date d’acquisition',
            'photo_path' => 'photo',
        ];
    }
}
