<?php

use App\Actions\Materiels;
use App\Enums\Etat;
use App\Exceptions\RegleMetierException;
use App\Models\Affectation;
use App\Models\Categorie;
use App\Models\Centre;
use App\Models\Emplacement;
use App\Models\Journal;
use App\Models\Materiel;
use App\Models\SousCategorie;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function actions(): Materiels
{
    return app(Materiels::class);
}

function donneesArticle(array $surcharge = []): array
{
    // Immobilier : l'emplacement est facultatif (le mobilier est testé à part).
    return ['type' => 'immobilier', 'designation' => 'Chaise', 'quantite' => 10, 'etat' => 'bon', ...$surcharge];
}

test('un administrateur enregistre un article : auteur, affectation et journal', function () {
    $admin = admin();
    $resp = responsable();
    $centre = Centre::factory()->create();

    $m = actions()->creer($admin, $centre, donneesArticle(['responsable_id' => $resp->id]));

    expect($m->enregistre_par)->toBe($admin->id)
        ->and($m->responsable_id)->toBe($resp->id)
        ->and($m->centre_id)->toBe($centre->id)
        ->and(Affectation::where('materiel_id', $m->id)->where('origine', 'creation')->exists())->toBeTrue();

    $entree = Journal::where('action', 'Création')->sole();
    expect($entree->materiel_id)->toBe($m->id)
        ->and($entree->centre_nom)->toBe($centre->nom)
        ->and($entree->responsable_id)->toBe($resp->id);
});

test('un responsable ne peut pas ajouter de matériel', function () {
    actions()->creer(responsable(), Centre::factory()->create(), donneesArticle());
})->throws(AuthorizationException::class);

test('validation : quantité ≥ 1, champs obligatoires, responsable actif', function (array $surcharge) {
    actions()->creer(admin(), Centre::factory()->create(), donneesArticle($surcharge));
})->with([
    'quantité nulle' => [['quantite' => 0]],
    'sans désignation' => [['designation' => '  ']],
    'mobilier sans emplacement' => [['type' => 'mobilier']],
    'type inconnu' => [['type' => 'voiture']],
    'date future' => [['date_acquisition' => now()->addDay()->toDateString()]],
])->throws(ValidationException::class);

test('la photo est redimensionnée, ré-encodée en JPEG, avec vignette', function () {
    Storage::fake('local');
    $photo = UploadedFile::fake()->image('photo.png', 3000, 2000);

    $m = actions()->creer(admin(), Centre::factory()->create(), donneesArticle(), $photo);

    expect($m->photo_path)->toEndWith('.jpg');
    Storage::disk('local')->assertExists($m->photo_path);
    Storage::disk('local')->assertExists(str_replace('materiels/', 'materiels/vignettes/', $m->photo_path));
    [$largeur] = getimagesizefromstring(Storage::disk('local')->get($m->photo_path));
    expect($largeur)->toBe(1280);
});

describe('renommage limité à 1 heure', function () {
    test('possible dans l’heure, journalisé avec ancien et nouveau nom', function () {
        $admin = admin();
        $m = actions()->creer($admin, Centre::factory()->create(), donneesArticle());

        $this->travel(59)->minutes();
        actions()->renommer($admin, $m, 'Chaise pliante');

        expect($m->fresh()->designation)->toBe('Chaise pliante');
        $entree = Journal::where('action', 'Renommage')->sole();
        expect($entree->detail)->toBe('Chaise → Chaise pliante')
            ->and($entree->donnees)->toEqual(['designation' => ['avant' => 'Chaise', 'apres' => 'Chaise pliante']]);
    });

    test('refusé après 1 heure, côté serveur', function () {
        $admin = admin();
        $m = actions()->creer($admin, Centre::factory()->create(), donneesArticle());

        $this->travel(61)->minutes();
        expect(fn () => actions()->renommer($admin, $m, 'Autre'))->toThrow(RegleMetierException::class, 'Délai d’une heure dépassé');
        expect($m->fresh()->designation)->toBe('Chaise');
    });

    test('refusé à un responsable, même dans l’heure', function () {
        $resp = responsable();
        $m = Materiel::factory()->pour($resp)->create();

        actions()->renommer($resp, $m, 'Autre');
    })->throws(AuthorizationException::class);
});

describe('changement d’état', function () {
    test('le responsable de l’article peut le signaler « abîmé »', function () {
        $resp = responsable();
        $m = Materiel::factory()->pour($resp)->create();

        actions()->changerEtat($resp, $m, Etat::Abime, Etat::Bon);

        expect($m->fresh()->etat)->toBe(Etat::Abime);
        expect(Journal::where('action', 'État')->sole()->alerte)->toBeFalse();
    });

    test('un passage en « bon » par un responsable déclenche une alerte', function () {
        $resp = responsable();
        $m = Materiel::factory()->pour($resp)->create(['etat' => Etat::Abime]);

        actions()->changerEtat($resp, $m, Etat::Bon, Etat::Abime);

        expect(Journal::where('action', 'État')->sole()->alerte)->toBeTrue();
    });

    test('passer d’un état en service à un autre (neuf → usé) n’est pas une alerte', function () {
        $resp = responsable();
        $m = Materiel::factory()->pour($resp)->create(['etat' => Etat::Neuf]);

        actions()->changerEtat($resp, $m, Etat::Use, Etat::Neuf);

        expect(Journal::where('action', 'État')->sole()->alerte)->toBeFalse();
    });

    test('remettre en service un article en panne : alerte si c’est un utilisateur', function () {
        $resp = responsable();
        $m = Materiel::factory()->pour($resp)->create(['etat' => Etat::EnPanne]);

        actions()->changerEtat($resp, $m, Etat::Use, Etat::EnPanne);

        expect(Journal::where('action', 'État')->sole()->alerte)->toBeTrue();
    });

    test('un passage en « bon » par un administrateur n’est pas une alerte', function () {
        $m = Materiel::factory()->create(['etat' => Etat::Abime]);
        actions()->changerEtat(admin(), $m, Etat::Bon, Etat::Abime);

        expect(Journal::where('action', 'État')->sole()->alerte)->toBeFalse();
    });

    test('un responsable ne peut pas changer l’état du matériel d’un autre', function () {
        $m = Materiel::factory()->pour(responsable())->create();
        actions()->changerEtat(responsable(), $m, Etat::Abime, Etat::Bon);
    })->throws(AuthorizationException::class);

    test('refus si l’état a changé entre-temps (confirmation périmée)', function () {
        $m = Materiel::factory()->create(['etat' => Etat::Abime]);
        actions()->changerEtat(admin(), $m, Etat::Abime, Etat::Bon);
    })->throws(RegleMetierException::class);
});

test('suppression logique (corbeille), en alerte, puis restauration', function () {
    $admin = admin();
    $m = Materiel::factory()->create();

    actions()->supprimer($admin, $m, 'Cassé');
    expect(Materiel::find($m->id))->toBeNull()
        ->and(Materiel::withTrashed()->find($m->id))->not->toBeNull();
    $entree = Journal::where('action', 'Suppression')->sole();
    expect($entree->alerte)->toBeTrue()->and($entree->detail)->toContain('Cassé');

    actions()->restaurer($admin, Materiel::withTrashed()->find($m->id));
    expect(Materiel::find($m->id))->not->toBeNull();
});

test('un responsable ne peut pas supprimer', function () {
    $resp = responsable();
    actions()->supprimer($resp, Materiel::factory()->pour($resp)->create());
})->throws(AuthorizationException::class);

test('la correction d’un article journalise les champs modifiés', function () {
    $m = Materiel::factory()->create(['quantite' => 5]);

    actions()->modifier(admin(), $m, ['quantite' => 7, 'designation' => 'Ignorée']);

    $m->refresh();
    expect($m->quantite)->toBe(7)->and($m->designation)->not->toBe('Ignorée');
    expect(Journal::where('action', 'Modification')->sole()->donnees)->toEqual(['quantite' => ['avant' => 5, 'apres' => 7]]);
});

test('l’historique des affectations est en ajout seul (base)', function () {
    $m = actions()->creer(admin(), Centre::factory()->create(), donneesArticle(['responsable_id' => responsable()->id]));
    DB::table('affectations')->where('materiel_id', $m->id)->update(['origine' => 'manuelle']);
})->throws(QueryException::class, 'ajout seul');

/** Données d'un mobilier complet (catégorie, type d'article, emplacement) dans un centre. */
function mobilierDans(Centre $centre, Emplacement $salle): array
{
    $cat = Categorie::firstOrCreate(['code' => 'MOB'], ['nom' => 'Mobilier']);
    $sc = SousCategorie::firstOrCreate(['code' => 'CHA'], ['nom' => 'Chaise', 'categorie_id' => $cat->id]);

    return donneesArticle(['type' => 'mobilier', 'categorie_id' => $cat->id, 'sous_categorie_id' => $sc->id, 'emplacement_id' => $salle->id]);
}

describe('emplacements', function () {
    test('le mobilier est rattaché à un emplacement de son centre', function () {
        $centre = Centre::factory()->create();
        $salle = Emplacement::create(['centre_id' => $centre->id, 'nom' => 'Salle RESA']);

        $m = actions()->creer(admin(), $centre, mobilierDans($centre, $salle));

        expect($m->nom_emplacement)->toBe('Salle RESA');
        expect(Journal::where('action', 'Création')->sole()->detail)->toContain('Salle RESA');
    });

    test('un emplacement d’un autre centre est refusé', function () {
        $ailleurs = Emplacement::create(['centre_id' => Centre::factory()->create()->id, 'nom' => 'Cour']);

        actions()->creer(admin(), Centre::factory()->create(), mobilierDans($ailleurs->centre, $ailleurs));
    })->throws(ValidationException::class);

    test('changer l’emplacement est journalisé avec les noms', function () {
        $centre = Centre::factory()->create();
        [$a, $b] = [Emplacement::create(['centre_id' => $centre->id, 'nom' => 'Magasin']), Emplacement::create(['centre_id' => $centre->id, 'nom' => 'Cour'])];
        $m = Materiel::factory()->create(['centre_id' => $centre->id, 'emplacement_id' => $a->id]);

        actions()->modifier(admin(), $m, ['emplacement_id' => $b->id]);

        expect($m->fresh()->nom_emplacement)->toBe('Cour')
            ->and(Journal::where('action', 'Modification')->sole()->donnees)->toEqual(['emplacement_id' => ['avant' => 'Magasin', 'apres' => 'Cour']]);
    });

    test('recherche par nom d’emplacement', function () {
        $centre = Centre::factory()->create();
        $salle = Emplacement::create(['centre_id' => $centre->id, 'nom' => 'Salle Wah Z']);
        Materiel::factory()->create(['centre_id' => $centre->id, 'emplacement_id' => $salle->id, 'designation' => 'Écran']);

        expect(Materiel::recherche('wah z')->pluck('designation')->all())->toBe(['Écran']);
    });
});
