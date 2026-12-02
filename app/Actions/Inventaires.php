<?php

namespace App\Actions;

use App\Enums\ActionJournal;
use App\Enums\Etat;
use App\Enums\StatutConstat;
use App\Enums\StatutInventaire;
use App\Exceptions\RegleMetierException;
use App\Models\Affectation;
use App\Models\Centre;
use App\Models\Inventaire;
use App\Models\InventaireLigne;
use App\Models\Materiel;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Inventaires périodiques (PATRIMOINE.md §5) : ouverture, justification par les
 * responsables, vérification par l'équipe, clôture avec gel irréversible.
 */
class Inventaires
{
    public function __construct(
        private Journal $journal,
        private Materiels $materiels,
    ) {}

    /** @param  array<string, mixed>  $donnees  nom, centre_id (null = tous), echeance, separation_des_taches */
    public function ouvrir(User $acteur, array $donnees): Inventaire
    {
        Gate::forUser($acteur)->authorize('create', Inventaire::class);

        $donnees['nom'] = trim((string) ($donnees['nom'] ?? ''));
        $donnees['centre_id'] = ($donnees['centre_id'] ?? '') === '' ? null : $donnees['centre_id'];
        $donnees['echeance'] = ($donnees['echeance'] ?? '') === '' ? null : $donnees['echeance'];
        $valides = Validator::make($donnees, [
            'nom' => ['required', 'string', 'max:120'],
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'echeance' => ['nullable', 'date', 'after_or_equal:today'],
            'separation_des_taches' => ['boolean'],
        ], [], ['centre_id' => 'périmètre', 'echeance' => 'échéance'])->validate();

        try {
            return DB::transaction(function () use ($acteur, $valides) {
                if (Inventaire::enCours()) {
                    throw new RegleMetierException('Un inventaire est déjà ouvert : clôturez-le avant d’en ouvrir un nouveau.');
                }

                $inventaire = Inventaire::create([
                    'nom' => $valides['nom'],
                    'centre_id' => $valides['centre_id'] ?? null,
                    'echeance' => $valides['echeance'] ?? null,
                    'separation_des_taches' => $valides['separation_des_taches'] ?? true,
                    'statut' => StatutInventaire::Ouvert,
                    'ouvert_par' => $acteur->id,
                    'ouvert_at' => now(),
                ]);

                $perimetre = $inventaire->centre_id ? Centre::find($inventaire->centre_id)->nom : 'tous les centres';
                $this->journal->enregistrer(
                    ActionJournal::InventaireOuvert,
                    "{$inventaire->nom} · {$perimetre}".($inventaire->separation_des_taches ? ' · séparation des tâches' : ''),
                    acteur: $acteur,
                );

                return $inventaire;
            });
        } catch (UniqueConstraintViolationException) {
            throw new RegleMetierException('Un inventaire est déjà ouvert : clôturez-le avant d’en ouvrir un nouveau.');
        }
    }

    /**
     * Justification par le responsable de l'article. Commentaire obligatoire
     * si l'article n'est pas « présent » ; « endommagé » le passe en « abîmé ».
     */
    public function justifier(User $acteur, Inventaire $inventaire, Materiel $materiel, StatutConstat $statut, ?string $commentaire): void
    {
        Gate::forUser($acteur)->authorize('justifier', $materiel);
        $commentaire = trim((string) $commentaire) ?: null;

        if ($statut !== StatutConstat::Present && $commentaire === null) {
            throw new RegleMetierException('Précisez une justification : un commentaire est obligatoire pour un article absent ou endommagé.');
        }

        DB::transaction(function () use ($acteur, $inventaire, $materiel, $statut, $commentaire) {
            $inventaire = $this->verrouillerOuvert($inventaire);
            $materiel = Materiel::lockForUpdate()->findOrFail($materiel->id);
            $this->verifierPerimetre($inventaire, $materiel);

            InventaireLigne::updateOrCreate(
                ['inventaire_id' => $inventaire->id, 'materiel_id' => $materiel->id],
                [
                    'justification_statut' => $statut,
                    'justification_commentaire' => $commentaire,
                    'justifie_par' => $acteur->id,
                    'justifie_at' => now(),
                ],
            );

            if ($statut === StatutConstat::Endommage && $materiel->etat->enService()) {
                $this->materiels->appliquerEtat($acteur, $materiel, Etat::Abime, 'justification « endommagé »');
            }

            $this->journal->enregistrer(
                ActionJournal::Justification,
                "{$inventaire->nom} : {$statut->libelle()}".($commentaire ? " — {$commentaire}" : ''),
                $materiel,
                $materiel->responsable,
                alerte: $statut !== StatutConstat::Present,
                acteur: $acteur,
            );
        });
    }

    /**
     * Vérification par l'équipe. Commentaire obligatoire en cas d'anomalie.
     * Séparation des tâches : un administrateur ne vérifie pas un article
     * qu'il a enregistré ou dont il a effectué une affectation.
     */
    public function verifier(User $acteur, Inventaire $inventaire, Materiel $materiel, StatutConstat $statut, Etat $etat, ?string $commentaire): void
    {
        Gate::forUser($acteur)->authorize('verifier', $materiel);
        $commentaire = trim((string) $commentaire) ?: null;

        if (($statut !== StatutConstat::Present || ! $etat->enService()) && $commentaire === null) {
            throw new RegleMetierException('Précisez un commentaire : il est obligatoire en cas d’anomalie (absent, endommagé, ou état à traiter).');
        }

        DB::transaction(function () use ($acteur, $inventaire, $materiel, $statut, $etat, $commentaire) {
            $inventaire = $this->verrouillerOuvert($inventaire);
            $materiel = Materiel::lockForUpdate()->findOrFail($materiel->id);
            $this->verifierPerimetre($inventaire, $materiel);

            if ($inventaire->separation_des_taches && $this->aEnregistreOuAffecte($acteur, $materiel)) {
                throw new RegleMetierException('Séparation des tâches : vous avez enregistré ou affecté cet article, un autre administrateur doit le vérifier.');
            }

            InventaireLigne::updateOrCreate(
                ['inventaire_id' => $inventaire->id, 'materiel_id' => $materiel->id],
                [
                    'verification_statut' => $statut,
                    'verification_etat' => $etat,
                    'verification_commentaire' => $commentaire,
                    'verifie_par' => $acteur->id,
                    'verifie_at' => now(),
                ],
            );

            $this->materiels->appliquerEtat($acteur, $materiel, $etat, 'vérification d’inventaire');

            $this->journal->enregistrer(
                ActionJournal::Verification,
                "{$inventaire->nom} : {$statut->libelle()} · état ".mb_strtolower($etat->libelle()).($commentaire ? " — {$commentaire}" : ''),
                $materiel,
                $materiel->responsable,
                acteur: $acteur,
            );
        });
    }

    public function aEnregistreOuAffecte(User $admin, Materiel $materiel): bool
    {
        return $materiel->enregistre_par === $admin->id
            || Affectation::where('materiel_id', $materiel->id)->where('effectue_par', $admin->id)->exists();
    }

    /**
     * Clôture et gel, en une seule transaction :
     *  1. une ligne pour chaque article du périmètre (même non justifié ni vérifié) ;
     *  2. copie figée de chaque article dans sa ligne ;
     *  3. passage au statut « clos » — les triggers rendent alors tout immuable.
     */
    public function cloturer(User $acteur, Inventaire $inventaire): void
    {
        Gate::forUser($acteur)->authorize('cloturer', $inventaire);

        DB::transaction(function () use ($acteur, $inventaire) {
            $inventaire = $this->verrouillerOuvert($inventaire);
            $maintenant = now();

            // 1. Lignes manquantes pour les articles du périmètre.
            $ids = $inventaire->materielsDuPerimetre()->pluck('id');
            $existantes = InventaireLigne::where('inventaire_id', $inventaire->id)->pluck('materiel_id');
            $manquants = $ids->diff($existantes);
            foreach ($manquants->chunk(500) as $paquet) {
                InventaireLigne::insert($paquet->map(fn ($id) => [
                    'inventaire_id' => $inventaire->id,
                    'materiel_id' => $id,
                    'created_at' => $maintenant,
                    'updated_at' => $maintenant,
                ])->values()->all());
            }

            // 2. Copie figée (y compris les articles supprimés pendant l'inventaire).
            DB::update(<<<'SQL'
                UPDATE inventaire_lignes l SET
                    fige_code = m.code,
                    fige_centre = c.nom,
                    fige_type = m.type,
                    fige_designation = m.designation,
                    fige_emplacement = e.nom,
                    fige_responsable_id = m.responsable_id,
                    fige_responsable_nom = u.name,
                    fige_quantite = m.quantite,
                    fige_etat = m.etat,
                    fige_observations = m.observations,
                    fige_date_acquisition = m.date_acquisition,
                    fige_supprime = (m.deleted_at IS NOT NULL),
                    fige_at = ?,
                    updated_at = ?
                FROM materiels m
                JOIN centres c ON c.id = m.centre_id
                LEFT JOIN users u ON u.id = m.responsable_id
                LEFT JOIN emplacements e ON e.id = m.emplacement_id
                WHERE l.inventaire_id = ? AND m.id = l.materiel_id
            SQL, [$maintenant, $maintenant, $inventaire->id]);

            $total = InventaireLigne::where('inventaire_id', $inventaire->id)->count();

            // 3. Clôture : à partir d'ici, la base refuse toute modification.
            $inventaire->update([
                'statut' => StatutInventaire::Clos,
                'cloture_par' => $acteur->id,
                'cloture_at' => $maintenant,
                'nb_articles' => $total,
            ]);

            $this->journal->enregistrer(ActionJournal::InventaireClos, "{$inventaire->nom} : {$total} article(s) figé(s)", acteur: $acteur);
        });
    }

    private function verrouillerOuvert(Inventaire $inventaire): Inventaire
    {
        $inventaire = Inventaire::lockForUpdate()->findOrFail($inventaire->id);
        if (! $inventaire->estOuvert()) {
            throw new RegleMetierException('Cet inventaire est clôturé : il ne peut plus être modifié.');
        }

        return $inventaire;
    }

    private function verifierPerimetre(Inventaire $inventaire, Materiel $materiel): void
    {
        if (! $inventaire->couvre($materiel)) {
            throw new RegleMetierException('Cet article n’est pas dans le périmètre de l’inventaire.');
        }
    }
}
