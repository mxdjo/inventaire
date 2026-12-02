<?php

use App\Actions\Affectations;
use App\Actions\Materiels;
use App\Enums\Etat;
use App\Livewire\Journal\Index;
use App\Models\Journal;
use App\Models\Materiel;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = admin();
    $this->awa = responsable(['name' => 'Awa']);
    $this->koffi = responsable(['name' => 'Koffi']);
    $this->mAwa = Materiel::factory()->pour($this->awa)->create(['designation' => 'Chaise', 'etat' => Etat::PasBon]);
    $this->mKoffi = Materiel::factory()->pour($this->koffi)->create(['designation' => 'Armoire']);

    // Awa repasse sa chaise en bon état (alerte) ; l'admin supprime l'armoire de Koffi (alerte).
    app(Materiels::class)->changerEtat($this->awa, $this->mAwa, Etat::Bon, Etat::PasBon);
    app(Materiels::class)->supprimer($this->admin, $this->mKoffi);
});

test('un responsable ne voit que le journal de ses articles', function () {
    $this->actingAs($this->awa);

    Livewire::test(Index::class)
        ->assertSee('Chaise')
        ->assertDontSee('Armoire');
});

test('un responsable garde la trace des événements où il était responsable', function () {
    // L'armoire supprimée concernait Koffi : il voit toujours l'événement.
    $this->actingAs($this->koffi);
    Livewire::test(Index::class)->assertSee('Armoire')->assertSee('Suppression');
});

test('un ancien responsable ne voit plus les nouveaux événements après réaffectation', function () {
    app(Affectations::class)->affecter($this->admin, $this->mAwa, $this->koffi);
    app(Materiels::class)->changerEtat($this->admin, $this->mAwa, Etat::PasBon, Etat::Bon);

    $visibles = Journal::visiblePour($this->awa)->where('materiel_id', $this->mAwa->id)->pluck('action')->all();
    expect($visibles)->toContain('État')        // son propre changement
        ->toContain('Affectation');             // l'affectation qui le concernait
    expect(Journal::visiblePour($this->awa)->where('acteur_id', $this->admin->id)->where('action', 'État')->exists())->toBeFalse();
});

test('l’administrateur filtre par responsable et alertes seulement', function () {
    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->set('alertes', true)
        ->assertSee('Suppression')
        ->assertDontSee('Création')
        ->set('responsable', (string) $this->awa->id)
        ->assertSee('Chaise')
        ->assertDontSee('Armoire');
});

test('recherche insensible aux accents', function () {
    $this->actingAs($this->admin);
    Livewire::test(Index::class)->set('q', 'etat')->assertSee('bon');
});

test('export du journal : responsable limité à ses événements, colonnes et alerte', function () {
    $reponse = $this->actingAs($this->awa)->get(route('journal.export', ['responsable' => $this->koffi->id]));

    $lignes = lignesExcel($reponse);
    expect($lignes[0])->toBe(['Date', 'Action', 'Détail', 'Alerte', 'Centre ECK', 'Code', 'Désignation', 'Responsable', 'Effectué par']);
    $designations = array_unique(array_column(array_slice($lignes, 1), 6));
    expect(array_values($designations))->toBe(['Chaise']);
    expect($reponse->headers->get('content-disposition'))->toContain('journal-awa-');
});

test('export administrateur des alertes', function () {
    $reponse = $this->actingAs($this->admin)->get(route('journal.export', ['alertes' => 1]));

    $lignes = array_slice(lignesExcel($reponse), 1);
    expect(collect($lignes)->pluck(3)->unique()->values()->all())->toBe(['Oui']);
    expect($reponse->headers->get('content-disposition'))->toContain('journal-tous-alertes-');
});
