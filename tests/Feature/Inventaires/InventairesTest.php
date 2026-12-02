<?php

use App\Actions\Affectations;
use App\Actions\Inventaires;
use App\Actions\Materiels;
use App\Enums\Etat;
use App\Enums\StatutConstat;
use App\Exceptions\RegleMetierException;
use App\Livewire\Inventaires\Detail;
use App\Livewire\MonMateriel\Index as MonMateriel;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Inventaire;
use App\Models\InventaireLigne;
use App\Models\Journal;
use App\Models\Materiel;
use App\Services\RapportInventaire;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function inventaires(): Inventaires
{
    return app(Inventaires::class);
}

beforeEach(function () {
    $this->saisie = admin(['name' => 'Admin Saisie']);      // enregistre le matériel
    $this->controle = admin(['name' => 'Admin Contrôle']);  // vérifie
    $this->awa = responsable(['name' => 'Awa']);
    $this->centre = Centre::factory()->create(['nom' => 'Palmeraie']);
    $this->m = Materiel::factory()->pour($this->awa)->create([
        'centre_id' => $this->centre->id, 'designation' => 'Chaise', 'enregistre_par' => $this->saisie->id,
    ]);
    $this->inv = inventaires()->ouvrir($this->saisie, ['nom' => 'Inventaire T4 2026', 'centre_id' => $this->centre->id]);
});

describe('ouverture', function () {
    test('un seul inventaire ouvert à la fois', function () {
        expect(fn () => inventaires()->ouvrir($this->saisie, ['nom' => 'Autre']))->toThrow(RegleMetierException::class, 'déjà ouvert');
    });

    test('la base garantit aussi l’unicité de l’inventaire ouvert', function () {
        Inventaire::create(['nom' => 'Pirate', 'statut' => 'ouvert', 'ouvert_par' => $this->saisie->id, 'ouvert_at' => now()]);
    })->throws(UniqueConstraintViolationException::class);

    test('réservée aux administrateurs, séparation des tâches activée par défaut, journalisée', function () {
        expect($this->inv->separation_des_taches)->toBeTrue()
            ->and(Journal::where('action', 'Inventaire ouvert')->exists())->toBeTrue();
        expect(fn () => inventaires()->ouvrir($this->awa, ['nom' => 'X']))->toThrow(AuthorizationException::class);
    });
});

describe('justification par le responsable', function () {
    test('présent, sans commentaire', function () {
        inventaires()->justifier($this->awa, $this->inv, $this->m, StatutConstat::Present, null);

        $l = InventaireLigne::sole();
        expect($l->justification_statut)->toBe(StatutConstat::Present)->and($l->justifie_par)->toBe($this->awa->id);
    });

    test('commentaire obligatoire si absent ou endommagé', function () {
        inventaires()->justifier($this->awa, $this->inv, $this->m, StatutConstat::Absent, '  ');
    })->throws(RegleMetierException::class, 'commentaire est obligatoire');

    test('« endommagé » passe l’article en « abîmé » et déclenche une alerte', function () {
        inventaires()->justifier($this->awa, $this->inv, $this->m, StatutConstat::Endommage, 'Pied cassé');

        expect($this->m->fresh()->etat)->toBe(Etat::Abime);
        expect(Journal::where('action', 'Justification')->sole()->alerte)->toBeTrue();
    });

    test('un responsable ne justifie pas le matériel d’un autre', function () {
        inventaires()->justifier(responsable(), $this->inv, $this->m, StatutConstat::Present, null);
    })->throws(AuthorizationException::class);

    test('hors périmètre : refusé', function () {
        $ailleurs = Materiel::factory()->pour($this->awa)->create();
        inventaires()->justifier($this->awa, $this->inv, $ailleurs, StatutConstat::Present, null);
    })->throws(RegleMetierException::class, 'périmètre');

    test('depuis « Mon matériel »', function () {
        $this->actingAs($this->awa);
        Livewire::test(MonMateriel::class)
            ->assertSee('Justifier (Inventaire T4 2026)')
            ->set("justifStatut.{$this->m->id}", 'absent')
            ->call('justifier', $this->m->id)
            ->assertSet('erreur', 'Précisez une justification : un commentaire est obligatoire pour un article absent ou endommagé.')
            ->set("justifCommentaire.{$this->m->id}", 'Prêtée au centre voisin')
            ->call('justifier', $this->m->id)
            ->assertSet('info', 'Justification enregistrée.');
    });
});

describe('vérification par l’équipe', function () {
    test('séparation des tâches : l’administrateur qui a enregistré l’article ne peut pas le vérifier', function () {
        inventaires()->verifier($this->saisie, $this->inv, $this->m, StatutConstat::Present, Etat::Bon, null);
    })->throws(RegleMetierException::class, 'Séparation des tâches');

    test('séparation des tâches : l’administrateur qui a affecté l’article ne peut pas le vérifier', function () {
        app(Affectations::class)->affecter($this->controle, $this->m, responsable());
        inventaires()->verifier($this->controle, $this->inv, $this->m->fresh(), StatutConstat::Present, Etat::Bon, null);
    })->throws(RegleMetierException::class, 'Séparation des tâches');

    test('un autre administrateur peut vérifier', function () {
        inventaires()->verifier($this->controle, $this->inv, $this->m, StatutConstat::Present, Etat::Bon, null);
        expect(InventaireLigne::sole()->resultat())->toBe('Conforme');
    });

    test('sans séparation des tâches, l’auteur de la saisie peut vérifier', function () {
        inventaires()->cloturer($this->controle, $this->inv);
        $inv = inventaires()->ouvrir($this->saisie, ['nom' => 'Test solo', 'separation_des_taches' => false]);

        inventaires()->verifier($this->saisie, $inv, $this->m, StatutConstat::Present, Etat::Bon, null);
        expect(InventaireLigne::where('inventaire_id', $inv->id)->sole()->verifie_par)->toBe($this->saisie->id);
    });

    test('commentaire obligatoire en cas d’anomalie, état du matériel mis à jour', function () {
        expect(fn () => inventaires()->verifier($this->controle, $this->inv, $this->m, StatutConstat::Present, Etat::Abime, ''))
            ->toThrow(RegleMetierException::class, 'commentaire');

        inventaires()->verifier($this->controle, $this->inv, $this->m, StatutConstat::Present, Etat::Abime, 'Assise fendue');
        expect($this->m->fresh()->etat)->toBe(Etat::Abime)
            ->and(InventaireLigne::sole()->resultat())->toBe('Anomalie');
    });

    test('un responsable ne peut pas vérifier', function () {
        inventaires()->verifier($this->awa, $this->inv, $this->m, StatutConstat::Present, Etat::Bon, null);
    })->throws(AuthorizationException::class);

    test('un article usé mais présent est conforme ; « à vérifier » est une anomalie', function () {
        inventaires()->verifier($this->controle, $this->inv, $this->m, StatutConstat::Present, Etat::Use, null);
        expect(InventaireLigne::sole()->resultat())->toBe('Conforme');

        inventaires()->verifier($this->controle, $this->inv, $this->m, StatutConstat::Present, Etat::AVerifier, 'Ne démarre plus');
        expect(InventaireLigne::sole()->fresh()->resultat())->toBe('Anomalie');
    });

    test('écart quand la justification diffère de la vérification', function () {
        inventaires()->justifier($this->awa, $this->inv, $this->m, StatutConstat::Present, null);
        inventaires()->verifier($this->controle, $this->inv, $this->m, StatutConstat::Absent, Etat::Bon, 'Introuvable');

        expect(InventaireLigne::sole()->ecart)->toBeTrue();
    });

    test('pas d’écart quand les deux concordent', function () {
        inventaires()->justifier($this->awa, $this->inv, $this->m, StatutConstat::Present, null);
        inventaires()->verifier($this->controle, $this->inv, $this->m, StatutConstat::Present, Etat::Bon, null);

        expect(InventaireLigne::sole()->ecart)->toBeFalse();
    });

    test('écran de détail : vérification et séparation des tâches affichée', function () {
        $this->actingAs($this->saisie);
        Livewire::test(Detail::class, ['inventaire' => $this->inv])
            ->assertSee('un autre administrateur doit le vérifier');

        $this->actingAs($this->controle);
        Livewire::test(Detail::class, ['inventaire' => $this->inv])
            ->call('verifier', $this->m->id)
            ->assertSet('info', 'Vérification enregistrée : Chaise.');
    });
});

describe('gel à la clôture', function () {
    beforeEach(function () {
        $this->nonTraite = Materiel::factory()->create(['centre_id' => $this->centre->id, 'designation' => 'Armoire', 'enregistre_par' => $this->saisie->id]);
        inventaires()->justifier($this->awa, $this->inv, $this->m, StatutConstat::Present, null);
        inventaires()->verifier($this->controle, $this->inv, $this->m, StatutConstat::Present, Etat::Bon, null);
        inventaires()->cloturer($this->controle, $this->inv);
        $this->inv->refresh();
    });

    test('une copie figée est écrite pour chaque article du périmètre', function () {
        expect($this->inv->nb_articles)->toBe(2)
            ->and(InventaireLigne::where('inventaire_id', $this->inv->id)->whereNull('fige_at')->count())->toBe(0);
        $l = InventaireLigne::where('materiel_id', $this->m->id)->sole();
        expect($l->fige_designation)->toBe('Chaise')->and($l->fige_responsable_nom)->toBe('Awa')->and($l->fige_centre)->toBe('Palmeraie');
        expect(InventaireLigne::where('materiel_id', $this->nonTraite->id)->sole()->resultat())->toBe('Non vérifié');
    });

    test('le rapport ne change plus quand le matériel est modifié ensuite', function () {
        $avant = app(RapportInventaire::class)->lignes($this->inv)->map(fn ($r) => array_diff_key($r, ['ligne' => 1]))->all();

        $this->travel(5)->minutes();
        $ailleurs = Emplacement::create(['centre_id' => $this->centre->id, 'nom' => 'Ailleurs']);
        app(Materiels::class)->modifier($this->saisie, $this->m, ['quantite' => 99, 'emplacement_id' => $ailleurs->id]);
        app(Affectations::class)->affecter($this->saisie, $this->m, responsable(['name' => 'Nouveau']));
        app(Materiels::class)->supprimer($this->saisie, $this->nonTraite);

        $apres = app(RapportInventaire::class)->lignes($this->inv->fresh())->map(fn ($r) => array_diff_key($r, ['ligne' => 1]))->all();
        expect($apres)->toBe($avant);
    });

    test('plus aucune justification ni vérification possible', function () {
        expect(fn () => inventaires()->justifier($this->awa, $this->inv, $this->m, StatutConstat::Absent, 'x'))
            ->toThrow(RegleMetierException::class, 'clôturé');
        expect(fn () => inventaires()->verifier($this->controle, $this->inv, $this->nonTraite, StatutConstat::Present, Etat::Bon, null))
            ->toThrow(RegleMetierException::class, 'clôturé');
        expect(fn () => inventaires()->cloturer($this->controle, $this->inv))->toThrow(RegleMetierException::class);
    });

    test('la base refuse la modification d’une ligne figée', function () {
        DB::update("UPDATE inventaire_lignes SET fige_designation = 'falsifié' WHERE inventaire_id = ?", [$this->inv->id]);
    })->throws(QueryException::class, 'gel irréversible');

    test('la base refuse la suppression d’une ligne figée', function () {
        DB::delete('DELETE FROM inventaire_lignes WHERE inventaire_id = ?', [$this->inv->id]);
    })->throws(QueryException::class, 'gel irréversible');

    test('la base refuse l’ajout d’une ligne à un inventaire clos', function () {
        $m = Materiel::factory()->create(['centre_id' => $this->centre->id]);
        DB::table('inventaire_lignes')->insert(['inventaire_id' => $this->inv->id, 'materiel_id' => $m->id]);
    })->throws(QueryException::class, 'gel irréversible');

    test('la base refuse de rouvrir ou supprimer un inventaire clos', function () {
        expect(fn () => DB::update("UPDATE inventaires SET statut = 'ouvert' WHERE id = ?", [$this->inv->id]))
            ->toThrow(QueryException::class, 'gel irréversible');
    });

    test('rapport Excel : résultat, écart, nom de fichier', function () {
        $reponse = $this->actingAs($this->controle)->get(route('inventaires.export', $this->inv));

        $lignes = lignesExcel($reponse);
        expect($lignes[0][6])->toBe('État au gel')
            ->and(end($lignes[0]))->toBe('Résultat');
        $resultats = collect(array_slice($lignes, 1))->mapWithKeys(fn ($l) => [$l[2] => end($l)])->all();
        expect($resultats)->toEqual(['Chaise' => 'Conforme', 'Armoire' => 'Non vérifié']);
        expect($reponse->headers->get('content-disposition'))->toContain('inventaire-inventaire-t4-2026-');
    });

    test('l’export du matériel indique le dernier inventaire', function () {
        $lignes = lignesExcel($this->actingAs($this->controle)->get(route('materiels.export', ['centre' => '*'])));
        $i = array_search('Chaise', colonneExcel($lignes, 'Désignation'), true);
        expect(colonneExcel($lignes, 'Dernier inventaire')[$i])->toBe('Inventaire T4 2026')
            ->and(colonneExcel($lignes, 'Résultat au dernier inventaire')[$i])->toBe('Conforme');
    });
});

test('un responsable n’a accès ni aux inventaires ni aux rapports', function () {
    $this->actingAs($this->awa)->get(route('inventaires.index'))->assertForbidden();
    $this->actingAs($this->awa)->get(route('inventaires.show', $this->inv))->assertForbidden();
    $this->actingAs($this->awa)->get(route('inventaires.export', $this->inv))->assertForbidden();
});
