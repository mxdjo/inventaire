<?php

use App\Actions\Centres;
use App\Actions\Emplacements;
use App\Livewire\Centres\Gestion;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Journal;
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
    $this->artisan('eck:referentiel')->expectsOutputToContain('0 centre(s) et 0 emplacement(s)');

    expect(Centre::count())->toBe(26)
        ->and(Centre::where('nom', 'Centre ECK de Divo')->sole()->code_court)->toBe('DIVO2')
        ->and(Centre::where('nom', 'Centre ECK d\'Adjamé')->exists())->toBeTrue()
        ->and(Emplacement::whereHas('centre', fn ($q) => $q->where('code_court', 'PALM'))->count())->toBe(31);
});
