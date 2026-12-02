<?php

use App\Actions\Centres;
use App\Actions\Emplacements;
use App\Livewire\Centres\Gestion;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Journal;
use App\Models\Materiel;
use App\Models\SousCategorie;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('emplacements : création, nom unique par centre, renommage journalisé', function () {
    $admin = admin();
    [$a, $b] = Centre::factory()->count(2)->create();

    $e = app(Emplacements::class)->creer($admin, $a, ' Salle   RESA ');
    app(Emplacements::class)->creer($admin, $b, 'Salle RESA'); // même nom, autre centre : autorisé
    expect($e->nom)->toBe('Salle RESA');
    expect(fn () => app(Emplacements::class)->creer($admin, $a, 'salle resa'))->not->toThrow(Exception::class); // casse différente

    expect(fn () => app(Emplacements::class)->creer($admin, $a, 'Salle RESA'))->toThrow(ValidationException::class);

    app(Emplacements::class)->renommer($admin, $e, 'Salle de réunion RESA');
    expect($e->fresh()->nom)->toBe('Salle de réunion RESA')
        ->and(Journal::where('action', 'Emplacement modifié')->exists())->toBeTrue();
});

test('emplacements et centres : réservés aux administrateurs', function () {
    $centre = Centre::factory()->create();
    expect(fn () => app(Emplacements::class)->creer(responsable(), $centre, 'Cour'))->toThrow(AuthorizationException::class)
        ->and(fn () => app(Centres::class)->modifier(responsable(), $centre, 'X', 'X'))->toThrow(AuthorizationException::class);
    $this->actingAs(responsable())->get('/centres')->assertForbidden();
});

test('renommer un centre et changer son code court', function () {
    $centre = Centre::factory()->create(['nom' => 'Centre ECK de Oume', 'code_court' => 'OUM']);
    app(Centres::class)->modifier(admin(), $centre, 'Centre ECK d\'Oumé', 'oume');

    expect($centre->fresh()->nom)->toBe('Centre ECK d\'Oumé')->and($centre->fresh()->code_court)->toBe('OUME')
        ->and(Journal::where('action', 'Centre modifié')->sole()->detail)->toContain('→');
});

test('écran de gestion : choisir un centre et ajouter un emplacement', function () {
    $centre = Centre::factory()->create(['nom' => 'Centre ECK de Divo']);
    $this->actingAs(admin());

    Livewire::test(Gestion::class)
        ->call('choisir', $centre->id)
        ->assertSet('nomCentre', 'Centre ECK de Divo')
        ->set('nouvelEmplacement', 'Salle principale')
        ->call('ajouterEmplacement')
        ->assertSee('Salle principale');

    expect(Emplacement::where('centre_id', $centre->id)->pluck('nom')->all())->toBe(['Salle principale']);
});

test('eck:referentiel charge les 25 centres et les emplacements de la Palmeraie, sans doublon', function () {
    Centre::factory()->create(['nom' => 'Centre ECK de la palmeraie', 'code_court' => 'PALM']); // déjà là, autre casse
    Centre::factory()->create(['nom' => 'Autre', 'code_court' => 'DIVO']);                       // code déjà pris

    $this->artisan('eck:referentiel')->assertSuccessful();
    $this->artisan('eck:referentiel')->expectsOutputToContain('0 centres, 0 emplacements, 0 catégories, 0 sous-catégories');

    expect(Centre::count())->toBe(26)
        ->and(SousCategorie::count())->toBe(67)
        ->and(Emplacement::whereHas('centre', fn ($q) => $q->where('code_court', 'PALM'))->where('nom', 'Salle Wah Z')->value('code'))->toBe('SWZ')
        ->and(Centre::where('nom', 'Centre ECK de Divo')->sole()->code_court)->toBe('DIVO2')
        ->and(Centre::where('nom', 'Centre ECK d\'Adjamé')->exists())->toBeTrue()
        ->and(Emplacement::whereHas('centre', fn ($q) => $q->where('code_court', 'PALM'))->count())->toBe(31);
});

test('vue Centre et vue Emplacement : réservées aux admins, matériel regroupé par salle', function () {
    $centre = Centre::factory()->create();
    $salle = Emplacement::create(['centre_id' => $centre->id, 'nom' => 'Salle Wah Z', 'code' => 'SWZ']);
    $vide = Emplacement::create(['centre_id' => $centre->id, 'nom' => 'Magasin', 'code' => 'MAG']);
    Materiel::factory()->create(['centre_id' => $centre->id, 'emplacement_id' => $salle->id, 'designation' => 'Chaise VIP']);

    $this->actingAs(responsable())->get(route('centres.show', $centre))->assertForbidden();
    $this->actingAs(responsable())->get(route('emplacements.show', $salle))->assertForbidden();

    $this->actingAs(admin())->get(route('centres.show', $centre))->assertOk()
        ->assertSee('Salle Wah Z')->assertSee('Chaise VIP')->assertSee('Emplacements sans matériel enregistré (1)')->assertSee('Magasin');
    $this->get(route('emplacements.show', $salle))->assertOk()->assertSee('Chaise VIP')->assertSee('jamais inventorié');
});

test('export d’un emplacement', function () {
    $centre = Centre::factory()->create(['code_court' => 'PALM']);
    $salle = Emplacement::create(['centre_id' => $centre->id, 'nom' => 'Salle Wah Z', 'code' => 'SWZ']);
    Materiel::factory()->create(['centre_id' => $centre->id, 'emplacement_id' => $salle->id, 'designation' => 'Chaise VIP']);
    Materiel::factory()->create(['centre_id' => $centre->id, 'designation' => 'Ailleurs']);

    $reponse = $this->actingAs(admin())->get(route('materiels.export', ['perimetre' => 'emplacement', 'emplacement_id' => $salle->id]));
    expect(colonneExcel(lignesExcel($reponse), 'Désignation'))->toBe(['Chaise VIP']);
    expect($reponse->headers->get('content-disposition'))->toContain('materiel-palm-salle-wah-z-');
});

test('page Nomenclature : s’affiche avec les catégories et le nombre d’articles par type', function () {
    $this->artisan('eck:referentiel');
    $sc = SousCategorie::where('code', 'CHA')->sole();
    Materiel::factory()->count(2)->create(['sous_categorie_id' => $sc->id]);

    $this->actingAs(responsable())->get(route('nomenclature'))->assertForbidden();
    $this->actingAs(admin())->get(route('nomenclature'))->assertOk()
        ->assertSee('Mobilier')->assertSee('Chaise')->assertSee('2 art.');
});
