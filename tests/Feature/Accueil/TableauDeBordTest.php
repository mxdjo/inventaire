<?php

use App\Actions\Inventaires;
use App\Enums\Etat;
use App\Livewire\Accueil\TableauDeBord;
use App\Livewire\Materiels\Index;
use App\Models\Centre;
use App\Models\Materiel;
use Livewire\Livewire;

test('tableau de bord administrateur : chiffres clés et répartition par centre', function () {
    $palm = Centre::factory()->create(['nom' => 'Palmeraie']);
    Materiel::factory()->count(2)->create(['centre_id' => $palm->id]);
    Materiel::factory()->pour(responsable())->create(['centre_id' => $palm->id, 'etat' => Etat::PasBon]);

    $this->actingAs(admin());
    $vue = Livewire::test(TableauDeBord::class)->assertSee('Palmeraie')->assertSee('Aucun inventaire n’est ouvert.');
    expect($vue->viewData('chiffres'))->toMatchArray(['articles' => 3, 'pasBons' => 1, 'nonAffectes' => 2]);
});

test('tableau de bord administrateur : progression de l’inventaire en cours', function () {
    $admin = admin();
    Materiel::factory()->count(2)->create();
    app(Inventaires::class)->ouvrir($admin, ['nom' => 'Inventaire T1']);

    $this->actingAs($admin);
    Livewire::test(TableauDeBord::class)->assertSee('Inventaire T1')->assertSee('0/2');
});

test('tableau de bord responsable : uniquement ses chiffres, et ce qu’il reste à justifier', function () {
    $awa = responsable();
    Materiel::factory()->pour($awa)->count(2)->create();
    Materiel::factory()->pour(responsable())->count(5)->create(['etat' => Etat::PasBon]);
    app(Inventaires::class)->ouvrir(admin(), ['nom' => 'Inventaire T2']);

    $this->actingAs($awa);
    $vue = Livewire::test(TableauDeBord::class)->assertSee('2 article(s) à justifier');
    expect($vue->viewData('chiffres'))->toMatchArray(['articles' => 2, 'pasBons' => 0]);
});

test('liste : filtres par état et articles non affectés', function () {
    Materiel::factory()->create(['designation' => 'Chaise cassée', 'etat' => Etat::PasBon]);
    Materiel::factory()->pour(responsable())->create(['designation' => 'Table affectée']);
    Materiel::factory()->create(['designation' => 'Banc libre']);

    $this->actingAs(admin());
    Livewire::test(Index::class)->set('centre', '*')
        ->set('etat', 'pas_bon')->assertSee('Chaise cassée')->assertDontSee('Banc libre')
        ->call('effacerFiltres')->set('sansResponsable', true)->assertSee('Banc libre')->assertDontSee('Table affectée');
});

test('liste : tri par désignation', function () {
    Materiel::factory()->create(['designation' => 'Zodiac']);
    Materiel::factory()->create(['designation' => 'Armoire']);

    $this->actingAs(admin());
    Livewire::test(Index::class)->set('centre', '*')->call('trier', 'designation')->assertSeeInOrder(['Armoire', 'Zodiac']);
});
