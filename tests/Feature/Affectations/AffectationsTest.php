<?php

use App\Actions\Affectations;
use App\Actions\Comptes;
use App\Exceptions\RegleMetierException;
use App\Livewire\Affectations\Index;
use App\Livewire\MonMateriel\Index as MonMateriel;
use App\Models\Affectation;
use App\Models\Centre;
use App\Models\Journal;
use App\Models\Materiel;
use App\Support\CentreDeTravail;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

test('affectation : responsable mis à jour, historique et journal', function () {
    $admin = admin();
    $awa = responsable(['name' => 'Awa']);
    $koffi = responsable(['name' => 'Koffi']);
    $m = Materiel::factory()->pour($awa)->create();

    app(Affectations::class)->affecter($admin, $m, $koffi);

    expect($m->fresh()->responsable_id)->toBe($koffi->id);
    $a = Affectation::where('materiel_id', $m->id)->sole();
    expect($a->de_user_id)->toBe($awa->id)->and($a->a_user_id)->toBe($koffi->id)->and($a->effectue_par)->toBe($admin->id);
    $j = Journal::where('action', 'Affectation')->sole();
    expect($j->detail)->toBe('Awa → Koffi')->and($j->responsable_id)->toBe($awa->id);
});

test('retirer une affectation', function () {
    $m = Materiel::factory()->pour(responsable())->create();
    app(Affectations::class)->affecter(admin(), $m, null);

    expect($m->fresh()->responsable_id)->toBeNull();
});

test('un responsable ne peut pas affecter', function () {
    $resp = responsable();
    app(Affectations::class)->affecter($resp, Materiel::factory()->pour($resp)->create(), responsable());
})->throws(AuthorizationException::class);

test('impossible d’affecter à un compte désactivé', function () {
    app(Affectations::class)->affecter(admin(), Materiel::factory()->create(), responsable(['actif' => false]));
})->throws(RegleMetierException::class);

test('un compte encore responsable de matériel ne peut pas être supprimé', function () {
    $resp = responsable();
    Materiel::factory()->pour($resp)->create();

    app(Comptes::class)->supprimer(admin(), $resp);
})->throws(RegleMetierException::class, 'réaffectez');

test('l’écran Affectations : réservé aux admins et affectation depuis la liste', function () {
    $centre = Centre::factory()->create();
    $m = Materiel::factory()->create(['centre_id' => $centre->id, 'designation' => 'Banc']);
    $resp = responsable();

    $this->actingAs(responsable())->get('/affectations')->assertForbidden();

    $this->actingAs(admin());
    CentreDeTravail::definir($centre);
    Livewire::test(Index::class)
        ->assertSee('Banc')
        ->call('affecter', $m->id, (string) $resp->id)
        ->assertSet('info', "Affecté à {$resp->name}.");

    expect($m->fresh()->responsable_id)->toBe($resp->id);
});

test('Mon matériel : uniquement le sien, avec changement d’état confirmé', function () {
    $awa = responsable();
    $m = Materiel::factory()->pour($awa)->create(['designation' => 'Ventilateur d’Awa']);
    Materiel::factory()->pour(responsable())->create(['designation' => 'Table d’un autre']);

    $this->actingAs($awa);
    Livewire::test(MonMateriel::class)
        ->assertSee('Ventilateur d’Awa')
        ->assertDontSee('Table d’un autre')
        ->call('demanderConfirmation', 'etat'.$m->id)
        ->set("nouvelEtat.{$m->id}", 'abime')
        ->assertSee('Confirmer : bon → abîmé')
        ->call('changerEtat', $m->id, 'abime', 'bon')
        ->assertSet('info', 'État mis à jour.');

    expect($m->fresh()->etat->value)->toBe('abime');
});

test('Mon matériel : impossible d’agir sur l’article d’un autre en forgeant la requête', function () {
    $autre = Materiel::factory()->pour(responsable())->create();

    $this->actingAs(responsable());
    Livewire::test(MonMateriel::class)
        ->call('changerEtat', $autre->id, 'abime', 'bon')
        ->assertSet('erreur', 'Action non autorisée.');

    expect($autre->fresh()->etat->value)->toBe('bon');
});

test('l’accueil affiche un tableau de bord adapté au rôle', function () {
    $this->actingAs(responsable())->get('/')->assertOk()->assertSee('Mes articles');
    $this->actingAs(admin())->get('/')->assertOk()->assertSee('Inventaire en cours');
});
