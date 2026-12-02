<?php

use App\Actions\Codes;
use App\Actions\Materiels;
use App\Enums\TypeMateriel;
use App\Livewire\Codes\Index;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Journal;
use App\Models\Materiel;
use App\Services\Codes\CodeGenerator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = admin();
    $this->palm = Centre::factory()->create(['code_court' => 'PALM']);
    $this->coco = Centre::factory()->create(['code_court' => 'COCO']);
});

test('format provisoire CENTRE-TYPE-SEQ, compteur par centre et par type', function () {
    $m1 = Materiel::factory()->create(['centre_id' => $this->palm->id]);
    $m2 = Materiel::factory()->create(['centre_id' => $this->palm->id]);
    $m3 = Materiel::factory()->create(['centre_id' => $this->palm->id, 'type' => TypeMateriel::Immobilier]);
    $m4 = Materiel::factory()->create(['centre_id' => $this->coco->id]);

    app(Codes::class)->genererManquants($this->admin);

    expect([$m1->fresh()->code, $m2->fresh()->code, $m3->fresh()->code, $m4->fresh()->code])
        ->toBe(['PALM-MOB-0001', 'PALM-MOB-0002', 'PALM-IMM-0001', 'COCO-MOB-0001']);
    expect(Journal::where('action', 'Code')->count())->toBe(4);
});

test('un code existant n’est jamais modifié ni réattribué', function () {
    $m = Materiel::factory()->create(['centre_id' => $this->palm->id, 'code' => 'ANCIEN-1']);
    $gen = app(CodeGenerator::class);

    expect($gen->attribuer($m, $this->admin))->toBe('ANCIEN-1');
});

test('un numéro déjà pris (code saisi à la main) est sauté', function () {
    Materiel::factory()->create(['centre_id' => $this->palm->id, 'code' => 'PALM-MOB-0001']);
    $m = Materiel::factory()->create(['centre_id' => $this->palm->id]);

    expect(app(CodeGenerator::class)->attribuer($m, $this->admin))->toBe('PALM-MOB-0002');
});

test('le compteur ne revient jamais en arrière, même après suppression', function () {
    $m1 = Materiel::factory()->create(['centre_id' => $this->palm->id]);
    app(CodeGenerator::class)->attribuer($m1, $this->admin);
    app(Materiels::class)->supprimer($this->admin, $m1);

    $m2 = Materiel::factory()->create(['centre_id' => $this->palm->id]);
    expect(app(CodeGenerator::class)->attribuer($m2, $this->admin))->toBe('PALM-MOB-0002');
});

test('la base refuse deux articles avec le même code', function () {
    Materiel::factory()->create(['code' => 'X-1']);
    Materiel::factory()->create(['code' => 'X-1']);
})->throws(UniqueConstraintViolationException::class);

test('le format est configurable (année, longueur, portée du compteur)', function () {
    config([
        'codes.motif' => 'ECK/{CENTRE}/{ANNEE}/{SEQ}',
        'codes.longueur_sequence' => 3,
        'codes.compteur_par' => ['centre'],
    ]);
    $m1 = Materiel::factory()->create(['centre_id' => $this->palm->id, 'date_acquisition' => '2023-04-01']);
    $m2 = Materiel::factory()->create(['centre_id' => $this->palm->id, 'type' => TypeMateriel::Immobilier, 'date_acquisition' => '2024-01-01']);

    $gen = app(CodeGenerator::class);
    expect($gen->attribuer($m1, $this->admin))->toBe('ECK/PALM/2023/001')
        ->and($gen->attribuer($m2, $this->admin))->toBe('ECK/PALM/2024/002');
});

test('génération limitée à un centre', function () {
    Materiel::factory()->create(['centre_id' => $this->palm->id]);
    $coco = Materiel::factory()->create(['centre_id' => $this->coco->id]);

    expect(app(Codes::class)->genererManquants($this->admin, $this->palm->id))->toBe(1)
        ->and($coco->fresh()->code)->toBeNull();
});

test('génération réservée aux administrateurs', function () {
    app(Codes::class)->genererManquants(responsable());
})->throws(AuthorizationException::class);

test('attribution automatique à l’enregistrement si activée', function () {
    config(['codes.auto_a_la_creation' => true]);
    $m = app(Materiels::class)->creer($this->admin, $this->palm, ['type' => 'mobilier', 'designation' => 'Banc', 'emplacement_id' => Emplacement::firstOrCreate(['centre_id' => $this->palm->id, 'nom' => 'Cour'])->id, 'quantite' => 1, 'etat' => 'bon']);

    expect($m->code)->toBe('PALM-MOB-0001');
});

test('pas d’attribution automatique par défaut', function () {
    $m = app(Materiels::class)->creer($this->admin, $this->palm, ['type' => 'mobilier', 'designation' => 'Banc', 'emplacement_id' => Emplacement::firstOrCreate(['centre_id' => $this->palm->id, 'nom' => 'Cour'])->id, 'quantite' => 1, 'etat' => 'bon']);

    expect($m->code)->toBeNull();
});

test('écran de génération : confirmation puis génération', function () {
    Materiel::factory()->count(2)->create(['centre_id' => $this->palm->id]);
    $this->actingAs(responsable())->get(route('codes.generer'))->assertForbidden();

    $this->actingAs($this->admin);
    Livewire::test(Index::class)
        ->set('centre', '')
        ->assertSee('PALM-MOB-0001')
        ->call('demanderConfirmation', 'generer')
        ->call('generer')
        ->assertSet('info', '2 code(s) généré(s).');
});
