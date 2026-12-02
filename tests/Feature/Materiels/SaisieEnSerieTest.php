<?php

use App\Livewire\Materiels\Creer;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Materiel;
use App\Support\CentreDeTravail;
use Livewire\Livewire;

test('sans centre de travail, l’ajout demande d’abord le centre', function () {
    $this->actingAs(admin())->get(route('materiels.create'))
        ->assertRedirect(route('centre.choix', ['retour' => '/materiels/ajouter']));
});

test('la saisie en série conserve type, emplacement, responsable et date', function () {
    $centre = Centre::factory()->create();
    $cour = Emplacement::create(['centre_id' => $centre->id, 'nom' => 'Cour']);
    $resp = responsable();
    $this->actingAs(admin());
    CentreDeTravail::definir($centre);

    Livewire::test(Creer::class)
        ->set('type', 'immobilier')
        ->set('designation', 'Forage')
        ->set('emplacement_id', (string) $cour->id)
        ->set('responsable_id', (string) $resp->id)
        ->set('date_acquisition', '2024-05-01')
        ->set('quantite', 2)
        ->call('enregistrer')
        ->assertHasNoErrors()
        ->assertSet('info', 'Enregistré : code IMMO-'.$centre->code_court.'-001. Vous pouvez saisir le suivant.')
        ->assertSet('designation', '')
        ->assertSet('quantite', 1)
        ->assertSet('type', 'immobilier')
        ->assertSet('emplacement_id', (string) $cour->id)
        ->assertSet('responsable_id', (string) $resp->id)
        ->assertSet('date_acquisition', '2024-05-01');

    $m = Materiel::sole();
    expect($m->centre_id)->toBe($centre->id)->and($m->quantite)->toBe(2);
});

test('les erreurs de validation s’affichent sur le formulaire', function () {
    $this->actingAs(admin());
    CentreDeTravail::definir(Centre::factory()->create());

    Livewire::test(Creer::class)
        ->set('designation', 'Chaise')
        ->set('quantite', 0)
        ->call('enregistrer')
        ->assertHasErrors(['quantite', 'emplacement_id']);

    expect(Materiel::count())->toBe(0);
});

test('suggestions de désignation dès 3 caractères, sans accents', function () {
    $this->actingAs(admin());
    CentreDeTravail::definir(Centre::factory()->create());

    $composant = Livewire::test(Creer::class)->set('designation', 'ec');
    expect($composant->get('suggestions'))->toBe([]);

    $composant->set('designation', 'ecr');
    expect($composant->get('suggestions'))->toContain('Écran');
});

test('ajout rapide d’un emplacement depuis le formulaire', function () {
    $centre = Centre::factory()->create();
    $this->actingAs(admin());
    CentreDeTravail::definir($centre);

    $vue = Livewire::test(Creer::class)
        ->set('nouvelEmplacement', '  Salle   DSS-2 ')
        ->call('ajouterEmplacement')
        ->assertSet('info', 'Emplacement ajouté.');

    $e = Emplacement::sole();
    expect($e->nom)->toBe('Salle DSS-2')->and($e->centre_id)->toBe($centre->id);
    $vue->assertSet('emplacement_id', (string) $e->id);
});
