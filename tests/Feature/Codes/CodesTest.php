<?php

use App\Actions\Codes;
use App\Actions\Materiels;
use App\Actions\Nomenclature;
use App\Enums\Etat;
use App\Livewire\Materiels\Fiche;
use App\Models\Categorie;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Journal;
use App\Models\Materiel;
use App\Models\SousCategorie;
use App\Services\Codes\Abreviation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->admin = admin();
    $this->palm = Centre::factory()->create(['code_court' => 'PALM']);
    $this->coco = Centre::factory()->create(['code_court' => 'COCO']);
    $this->swz = Emplacement::create(['centre_id' => $this->palm->id, 'nom' => 'Salle Wah Z', 'code' => 'SWZ']);
    $this->cour = Emplacement::create(['centre_id' => $this->palm->id, 'nom' => 'Cour', 'code' => 'COU']);
    $this->mob = Categorie::create(['nom' => 'Mobilier', 'code' => 'MOB']);
    $this->chaise = SousCategorie::create(['nom' => 'Chaise', 'code' => 'CHA', 'categorie_id' => $this->mob->id]);
    $this->table = SousCategorie::create(['nom' => 'Table', 'code' => 'TAB', 'categorie_id' => $this->mob->id]);
});

function enregistrer(Centre $centre, array $donnees): Materiel
{
    return app(Materiels::class)->creer(test()->admin, $centre, ['designation' => 'Article', 'quantite' => 1, 'etat' => 'bon', ...$donnees]);
}

function chaise(array $surcharge = []): Materiel
{
    return enregistrer(test()->palm, ['type' => 'mobilier', 'categorie_id' => test()->mob->id, 'sous_categorie_id' => test()->chaise->id, 'emplacement_id' => test()->swz->id, ...$surcharge]);
}

test('mobilier : CATÉGORIE-SOUSCAT-CENTRE-SALLE-NNN, attribué à l’enregistrement', function () {
    expect(chaise()->code)->toBe('MOB-CHA-PALM-SWZ-001')
        ->and(chaise()->code)->toBe('MOB-CHA-PALM-SWZ-002')
        ->and(chaise(['sous_categorie_id' => $this->table->id])->code)->toBe('MOB-TAB-PALM-SWZ-001')
        ->and(chaise(['emplacement_id' => $this->cour->id])->code)->toBe('MOB-CHA-PALM-COU-001');
    expect(Journal::where('action', 'Code')->count())->toBe(4);
});

test('immobilier : IMMO-CENTRE-NNN, compteur commun au centre', function () {
    expect(enregistrer($this->palm, ['type' => 'immobilier'])->code)->toBe('IMMO-PALM-001')
        ->and(enregistrer($this->palm, ['type' => 'immobilier', 'emplacement_id' => $this->cour->id])->code)->toBe('IMMO-PALM-002')
        ->and(enregistrer($this->coco, ['type' => 'immobilier'])->code)->toBe('IMMO-COCO-001');
});

test('catégorie, sous-catégorie et emplacement obligatoires pour le mobilier', function (string $champ) {
    chaise([$champ => null]);
})->with(['categorie_id', 'sous_categorie_id', 'emplacement_id'])->throws(ValidationException::class);

test('le code est figé : changer de salle ou de type ne le modifie pas', function () {
    $m = chaise();
    app(Materiels::class)->modifier($this->admin, $m, ['emplacement_id' => $this->cour->id, 'sous_categorie_id' => $this->table->id]);

    expect($m->fresh()->code)->toBe('MOB-CHA-PALM-SWZ-001')
        ->and($m->fresh()->nom_emplacement)->toBe('Cour');
});

test('changement de centre : nouveau code, ancien conservé et cherchable, jamais réutilisé', function () {
    $salle = Emplacement::create(['centre_id' => $this->coco->id, 'nom' => 'Salle de classe', 'code' => 'SDC']);
    $m = chaise();

    app(Materiels::class)->changerCentre($this->admin, $m, $this->coco, $salle->id);

    $m->refresh();
    expect($m->code)->toBe('MOB-CHA-COCO-SDC-001')
        ->and($m->anciens_codes)->toBe(['MOB-CHA-PALM-SWZ-001'])
        ->and(Materiel::recherche('PALM-SWZ-001')->pluck('id')->all())->toBe([$m->id]);
    expect(Journal::where('action', 'Changement de centre')->sole()->detail)->toContain('MOB-CHA-PALM-SWZ-001 → MOB-CHA-COCO-SDC-001');

    // Le numéro libéré n'est jamais redonné.
    expect(chaise()->code)->toBe('MOB-CHA-PALM-SWZ-002');
});

test('changement de centre : l’emplacement doit appartenir au nouveau centre', function () {
    app(Materiels::class)->changerCentre($this->admin, chaise(), $this->coco, $this->swz->id);
})->throws(ValidationException::class);

describe('scission de lot', function () {
    test('une partie du lot devient une nouvelle ligne avec son code', function () {
        $lot = chaise(['quantite' => 107, 'reference' => 'Plastique blanc']);

        $nouveau = app(Materiels::class)->scinder($this->admin, $lot, ['quantite' => 20, 'emplacement_id' => $this->cour->id, 'etat' => 'abime']);

        expect($lot->fresh()->quantite)->toBe(87)
            ->and($lot->fresh()->code)->toBe('MOB-CHA-PALM-SWZ-001')
            ->and($nouveau->quantite)->toBe(20)
            ->and($nouveau->code)->toBe('MOB-CHA-PALM-COU-001')
            ->and($nouveau->etat)->toBe(Etat::Abime)
            ->and($nouveau->reference)->toBe('Plastique blanc');
        expect(Journal::where('action', 'Scission de lot')->count())->toBe(2);
    });

    test('il reste toujours au moins un article dans le lot d’origine', function () {
        app(Materiels::class)->scinder($this->admin, chaise(['quantite' => 5]), ['quantite' => 5, 'emplacement_id' => $this->swz->id, 'etat' => 'bon']);
    })->throws(ValidationException::class);

    test('réservée aux administrateurs', function () {
        $resp = responsable();
        $lot = chaise(['quantite' => 5, 'responsable_id' => $resp->id]);
        app(Materiels::class)->scinder($resp, $lot, ['quantite' => 1, 'emplacement_id' => $this->swz->id, 'etat' => 'bon']);
    })->throws(AuthorizationException::class);
});

test('la base refuse deux articles avec le même code', function () {
    Materiel::factory()->create(['code' => 'X-1']);
    Materiel::factory()->create(['code' => 'X-1']);
})->throws(UniqueConstraintViolationException::class);

test('génération des codes manquants : les articles incomplets sont signalés', function () {
    $complet = Materiel::factory()->create(['centre_id' => $this->palm->id, 'categorie_id' => $this->mob->id, 'sous_categorie_id' => $this->chaise->id, 'emplacement_id' => $this->swz->id]);
    Materiel::factory()->create(['centre_id' => $this->palm->id]); // mobilier sans catégorie

    expect(app(Codes::class)->genererManquants($this->admin))->toBe([1, 1])
        ->and($complet->fresh()->code)->toBe('MOB-CHA-PALM-SWZ-001');
});

describe('nomenclature', function () {
    test('abréviations proposées selon la fiche', function () {
        expect(Abreviation::proposer('Table'))->toBe('TAB')
            ->and(Abreviation::proposer('Tabouret', ['TAB']))->toBe('TBR')
            ->and(Abreviation::proposer('Appatam Kata Daki'))->toBe('AKD')
            ->and(Abreviation::proposer('Bureau Vahana'))->toBe('BVA')
            ->and(Abreviation::proposer('Salle de réunion RESA'))->toBe('SRR');
    });

    test('un administrateur ajoute une sous-catégorie, code proposé et unique', function () {
        $s = app(Nomenclature::class)->creerSousCategorie($this->admin, 'Tabouret', null, $this->mob->id);
        expect($s->code)->toBe('TBR');

        expect(fn () => app(Nomenclature::class)->creerSousCategorie($this->admin, 'Autre', 'TAB'))->toThrow(ValidationException::class)
            ->and(fn () => app(Nomenclature::class)->creerCategorie($this->admin, 'Véhicules', 'vehi'))->toThrow(ValidationException::class)
            ->and(fn () => app(Nomenclature::class)->creerSousCategorie(responsable(), 'Lampe'))->toThrow(AuthorizationException::class);
    });
});

test('depuis la fiche : scinder un lot puis changer de centre', function () {
    $lot = chaise(['quantite' => 10]);
    $salle = Emplacement::create(['centre_id' => $this->coco->id, 'nom' => 'Salle de classe', 'code' => 'SDC']);
    $this->actingAs($this->admin);

    Livewire\Livewire::test(Fiche::class, ['materiel' => $lot])
        ->call('ouvrir', 'scission')
        ->set('scission.quantite', 3)
        ->set('scission.emplacement_id', (string) $this->cour->id)
        ->call('scinder')
        ->assertRedirect();
    expect($lot->fresh()->quantite)->toBe(7)
        ->and(Materiel::where('code', 'MOB-CHA-PALM-COU-001')->value('quantite'))->toBe(3);

    Livewire\Livewire::test(Fiche::class, ['materiel' => $lot->fresh()])
        ->call('ouvrir', 'centre')
        ->set('nouveauCentre', (string) $this->coco->id)
        ->set('nouvelEmplacement', (string) $salle->id)
        ->call('changerCentre')
        ->assertSet('info', 'Article déplacé. Nouveau code : MOB-CHA-COCO-SDC-001.');
});
