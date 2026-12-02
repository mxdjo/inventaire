<?php

use App\Actions\Centres;
use App\Livewire\Centres\Choix;
use App\Models\Centre;
use App\Models\Journal;
use App\Support\CentreDeTravail;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('un administrateur crée un centre, journalisé', function () {
    $centre = app(Centres::class)->creer(admin(), ['nom' => ' Centre ECK de la Palmeraie ', 'code_court' => 'palm']);

    expect($centre->nom)->toBe('Centre ECK de la Palmeraie')
        ->and($centre->code_court)->toBe('PALM')
        ->and(Journal::where('action', 'Centre créé')->exists())->toBeTrue();
});

test('un responsable ne peut pas créer de centre', function () {
    app(Centres::class)->creer(responsable(), ['nom' => 'X', 'code_court' => 'X']);
})->throws(AuthorizationException::class);

test('nom et code court uniques', function () {
    Centre::factory()->create(['nom' => 'Cocody', 'code_court' => 'COCO']);
    app(Centres::class)->creer(admin(), ['nom' => 'Cocody', 'code_court' => 'COC2']);
})->throws(ValidationException::class);

test('le choix du centre est réservé aux administrateurs', function () {
    $this->actingAs(responsable())->get('/centre')->assertForbidden();
});

test('le centre choisi devient l’espace de travail de la session', function () {
    $centre = Centre::factory()->create();
    $this->actingAs(admin());

    Livewire::test(Choix::class)
        ->set('centreId', $centre->id)
        ->call('choisir')
        ->assertRedirect('/');

    expect(CentreDeTravail::actuel()?->id)->toBe($centre->id);
});

test('création d’un centre depuis l’écran de choix', function () {
    $this->actingAs(admin());

    Livewire::test(Choix::class)
        ->set('nom', 'Centre ECK de Yopougon')
        ->set('codeCourt', 'yop')
        ->call('creer')
        ->assertRedirect('/');

    expect(CentreDeTravail::actuel()?->code_court)->toBe('YOP');
});

test('le retour après choix n’accepte qu’un chemin interne', function () {
    $centre = Centre::factory()->create();
    $this->actingAs(admin());

    Livewire::withQueryParams(['retour' => '//pirate.example'])
        ->test(Choix::class)
        ->set('centreId', $centre->id)
        ->call('choisir')
        ->assertRedirect('/');
});
