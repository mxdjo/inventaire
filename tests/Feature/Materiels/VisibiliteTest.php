<?php

use App\Livewire\Materiels\Index;
use App\Models\Coordination;
use App\Models\Journal;
use App\Models\Materiel;
use App\Services\Photos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->awa = responsable(['name' => 'Awa']);
    $this->koffi = responsable(['name' => 'Koffi']);
    $this->aAwa = Materiel::factory()->pour($this->awa)->create(['designation' => 'Chaise d’Awa']);
    $this->aKoffi = Materiel::factory()->pour($this->koffi)->create(['designation' => 'Table de Koffi']);
});

test('un responsable ne voit que son matériel dans la liste', function () {
    $this->actingAs($this->awa);

    Livewire::test(Index::class)
        ->assertSee('Chaise d’Awa')
        ->assertDontSee('Table de Koffi');
});

test('un administrateur voit tout le matériel (tous centres)', function () {
    $this->actingAs(admin());

    Livewire::test(Index::class)->set('centre', '*')
        ->assertSee('Chaise d’Awa')
        ->assertSee('Table de Koffi');
});

test('la fiche d’un article d’un autre responsable est refusée', function () {
    $this->actingAs($this->awa)->get(route('materiels.show', $this->aKoffi))->assertForbidden();
    $this->actingAs($this->awa)->get(route('materiels.show', $this->aAwa))->assertOk()->assertSee('Chaise d’Awa');
});

test('la photo d’un article d’un autre responsable est refusée', function () {
    Storage::fake('local');
    $this->aKoffi->update(['photo_path' => app(Photos::class)->enregistrer(UploadedFile::fake()->image('p.jpg'))]);

    $this->actingAs($this->awa)->get(route('materiels.photo', $this->aKoffi))->assertForbidden();
    $this->actingAs($this->koffi)->get(route('materiels.photo', $this->aKoffi))->assertOk();
});

test('l’export d’un responsable ne contient que son matériel, même en forçant les filtres', function () {
    $reponse = $this->actingAs($this->awa)->get(route('materiels.export', ['centre' => '*']));

    $reponse->assertOk();
    $lignes = lignesExcel($reponse);
    expect(colonneExcel($lignes, 'Désignation'))->toBe(['Chaise d’Awa']);
    expect($reponse->headers->get('content-disposition'))->toContain('materiel-awa-'.now()->format('Y-m-d').'.xlsx');
});

test('les écrans d’administration sont refusés à un responsable', function () {
    $this->actingAs($this->awa);
    $this->get(route('materiels.create'))->assertForbidden();
    $this->get(route('materiels.corbeille'))->assertForbidden();
});

test('l’export administrateur filtré par centre : colonnes, nom de fichier et journal', function () {
    $centre = $this->aAwa->centre;
    $reponse = $this->actingAs(admin())->get(route('materiels.export', ['centre' => $centre->id]));

    $lignes = lignesExcel($reponse);
    expect($lignes[0])->toBe(['Code', 'Anciens codes', 'Centre ECK', 'Type', 'Catégorie', 'Type d’article', 'Désignation', 'Référence', 'Emplacement',
        'Responsable', 'Coordination', 'Quantité', 'État', 'Observations', 'Date d’acquisition', 'Affecté le',
        'Dernier inventaire', 'Résultat au dernier inventaire', 'Enregistré par', 'Date d’enregistrement'])
        ->and(count($lignes))->toBe(2)
        ->and(colonneExcel($lignes, 'Centre ECK'))->toBe([$centre->nom]);
    expect($reponse->headers->get('content-disposition'))->toContain('materiel-'.Str::slug($centre->nom));
    expect(Journal::where('action', 'Export')->exists())->toBeTrue();
});

test('recherche insensible aux accents et à la casse', function () {
    Materiel::factory()->create(['designation' => 'Château d’eau']);
    $this->actingAs(admin());

    Livewire::test(Index::class)->set('centre', '*')->set('q', 'CHATEAU')
        ->assertSee('Château d’eau')
        ->assertDontSee('Chaise d’Awa');
});

describe('choix du périmètre de l’export', function () {
    test('un centre', function () {
        $autre = Materiel::factory()->create(['designation' => 'Banc ailleurs']);
        $lignes = lignesExcel($reponse = $this->actingAs(admin())->get(route('materiels.export', ['perimetre' => 'centre', 'centre_id' => $autre->centre_id])));

        expect(colonneExcel($lignes, 'Désignation'))->toBe(['Banc ailleurs']);
        expect($reponse->headers->get('content-disposition'))->toContain('materiel-'.Str::slug($autre->centre->nom));
    });

    test('un responsable, avec sa coordination', function () {
        $coord = Coordination::create(['nom' => 'Jeunesse']);
        $this->awa->update(['coordination_id' => $coord->id, 'fonction' => 'responsable']);
        $lignes = lignesExcel($reponse = $this->actingAs(admin())->get(route('materiels.export', ['perimetre' => 'responsable', 'responsable_id' => $this->awa->id])));

        expect(colonneExcel($lignes, 'Désignation'))->toBe(['Chaise d’Awa'])
            ->and(colonneExcel($lignes, 'Coordination'))->toBe(['Jeunesse']);
        expect($reponse->headers->get('content-disposition'))->toContain('materiel-awa-');
    });

    test('tous les centres', function () {
        $lignes = lignesExcel($this->actingAs(admin())->get(route('materiels.export', ['perimetre' => 'tous'])));
        expect(count($lignes))->toBe(3);
    });

    test('un responsable ne peut pas exporter le matériel d’un autre en choisissant le périmètre', function () {
        $lignes = lignesExcel($this->actingAs($this->awa)->get(route('materiels.export', ['perimetre' => 'responsable', 'responsable_id' => $this->koffi->id])));
        expect(colonneExcel($lignes, 'Désignation'))->toBe(['Chaise d’Awa']);
    });
});
