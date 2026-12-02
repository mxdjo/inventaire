<?php

use App\Actions\Comptes;
use App\Actions\Coordinations;
use App\Enums\Fonction;
use App\Enums\Role;
use App\Exceptions\RegleMetierException;
use App\Livewire\Utilisateurs\Index;
use App\Models\Centre;
use App\Models\Coordination;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function comptes(): Comptes
{
    return app(Comptes::class);
}

test('un administrateur crée un compte avec mot de passe provisoire à changer', function () {
    $admin = admin();

    $coord = Coordination::create(['nom' => 'Jeunesse']);
    [$user, $provisoire] = comptes()->creer($admin, ['name' => 'Awa Koné', 'identifiant' => 'Awa.Kone', 'role' => 'responsable', 'coordination_id' => $coord->id, 'fonction' => 'adjoint']);

    expect($user->identifiant)->toBe('awa.kone')
        ->and($user->rattachement())->toBe('Jeunesse · Adjoint(e)')
        ->and($user->role)->toBe(Role::Responsable)
        ->and($user->doit_changer_mot_de_passe)->toBeTrue()
        ->and(strlen($provisoire))->toBe(12)
        ->and(Hash::check($provisoire, $user->password))->toBeTrue()
        ->and(Journal::where('action', 'Compte créé')->where('acteur_id', $admin->id)->exists())->toBeTrue();
});

test('un responsable ne peut pas créer de compte', function () {
    comptes()->creer(responsable(), ['name' => 'X', 'identifiant' => 'x', 'role' => 'admin']);
})->throws(AuthorizationException::class);

test('identifiant unique et au bon format', function (string $identifiant) {
    responsable(['identifiant' => 'pris']);
    comptes()->creer(admin(), ['name' => 'X', 'identifiant' => $identifiant, 'role' => 'responsable']);
})->with(['déjà pris' => 'PRIS', 'accent' => 'élodie', 'espace' => 'a b'])->throws(ValidationException::class);

test('un administrateur ne peut pas changer son propre rôle', function () {
    $admin = admin();
    comptes()->changerRole($admin, $admin, Role::Responsable);
})->throws(RegleMetierException::class);

test('changement de rôle journalisé', function () {
    $cible = responsable();
    comptes()->changerRole(admin(), $cible, Role::Admin);

    expect($cible->fresh()->role)->toBe(Role::Admin)
        ->and(Journal::where('action', 'Compte modifié')->exists())->toBeTrue();
});

test('un administrateur ne peut pas se désactiver ni se supprimer', function () {
    $admin = admin();
    expect(fn () => comptes()->desactiver($admin, $admin))->toThrow(AuthorizationException::class)
        ->and(fn () => comptes()->supprimer($admin, $admin))->toThrow(AuthorizationException::class);
});

test('suppression logique d’un compte, journalisée', function () {
    $cible = responsable();
    comptes()->supprimer(admin(), $cible);

    expect(User::find($cible->id))->toBeNull()
        ->and(User::withTrashed()->find($cible->id)->actif)->toBeFalse()
        ->and(Journal::where('action', 'Compte supprimé')->exists())->toBeTrue();
});

test('réinitialiser un mot de passe impose un nouveau changement', function () {
    $cible = responsable();
    $provisoire = comptes()->reinitialiserMotDePasse(admin(), $cible);

    $cible->refresh();
    expect($cible->doit_changer_mot_de_passe)->toBeTrue()
        ->and(Hash::check($provisoire, $cible->password))->toBeTrue();
});

test('l’écran Utilisateurs est réservé aux administrateurs', function () {
    $this->actingAs(responsable())->get('/utilisateurs')->assertForbidden();
    $this->actingAs(admin())->get('/utilisateurs')->assertOk()->assertSee('Nouveau compte');
});

test('création depuis l’écran : le mot de passe provisoire est affiché une fois', function () {
    $this->actingAs(admin());

    $coord = Coordination::create(['nom' => 'Logistique']);
    Livewire::test(Index::class)
        ->set('rattachement', 'co:'.$coord->id)
        ->set('name', 'Koffi Yao')
        ->set('identifiant', 'koffi')
        ->set('role', 'responsable')
        ->call('creer')
        ->assertSet('info', 'Utilisateur créé.')
        ->assertSee('Mot de passe provisoire de Koffi Yao')
        ->call('masquerProvisoire')
        ->assertSet('provisoire', null);

    expect(User::where('identifiant', 'koffi')->exists())->toBeTrue();
});

test('suppression depuis l’écran avec étape de confirmation', function () {
    $this->actingAs(admin());
    $cible = responsable();

    Livewire::test(Index::class)
        ->call('demanderConfirmation', 'sup'.$cible->id)
        ->assertSee('Confirmer la suppression ?')
        ->call('supprimer', $cible->id)
        ->assertSet('info', 'Compte supprimé.');
});

test('un utilisateur doit avoir une coordination et une fonction ; pas un administrateur', function () {
    expect(fn () => comptes()->creer(admin(), ['name' => 'X', 'identifiant' => 'x', 'role' => 'responsable']))
        ->toThrow(ValidationException::class);

    $coord = Coordination::create(['nom' => 'Jeunesse']);
    [$adm] = comptes()->creer(admin(), ['name' => 'Chef', 'identifiant' => 'chef', 'role' => 'admin', 'coordination_id' => $coord->id, 'fonction' => 'membre']);
    expect($adm->coordination_id)->toBeNull()->and($adm->fonction)->toBeNull();
});

test('changement de coordination et de fonction, journalisé', function () {
    $a = Coordination::create(['nom' => 'Jeunesse']);
    $b = Coordination::create(['nom' => 'Logistique']);
    $cible = responsable(['coordination_id' => $a->id, 'fonction' => 'membre']);

    comptes()->changerRattachement(admin(), $cible, Fonction::Responsable, $b->id, null);

    expect($cible->fresh()->load('coordination')->rattachement())->toBe('Logistique · Responsable de coordination');
    expect(Journal::where('action', 'Compte modifié')->sole()->detail)->toContain('Jeunesse · Membre → Logistique');
});

test('les coordinations sont créées par un administrateur, noms uniques', function () {
    app(Coordinations::class)->creer(admin(), '  Jeunesse  ');
    expect(Coordination::sole()->nom)->toBe('Jeunesse')
        ->and(Journal::where('action', 'Coordination créée')->exists())->toBeTrue();

    expect(fn () => app(Coordinations::class)->creer(admin(), 'Jeunesse'))->toThrow(ValidationException::class)
        ->and(fn () => app(Coordinations::class)->creer(responsable(), 'Autre'))->toThrow(AuthorizationException::class);
});

describe('directeur local et rattachements', function () {
    test('un directeur local est rattaché à un centre', function () {
        $centre = Centre::factory()->create(['nom' => 'Centre ECK de Divo']);
        [$dl] = comptes()->creer(admin(), ['name' => 'Dir', 'identifiant' => 'dir', 'role' => 'responsable', 'fonction' => 'directeur_local', 'centre_id' => $centre->id]);

        expect($dl->rattachement())->toBe('Centre ECK de Divo · Directeur local')
            ->and($dl->coordination_id)->toBeNull()
            ->and($dl->peutGererMembres())->toBeTrue();
    });

    test('incohérences refusées', function (array $donnees) {
        $coord = Coordination::create(['nom' => 'Jeunesse']);
        $centre = Centre::factory()->create();
        $remplacer = fn ($v) => match ($v) {
            'COORD' => $coord->id, 'CENTRE' => $centre->id, default => $v
        };
        comptes()->creer(admin(), ['name' => 'X', 'identifiant' => 'x', 'role' => 'responsable', ...array_map($remplacer, $donnees)]);
    })->with([
        'directeur local sans centre' => [['fonction' => 'directeur_local', 'coordination_id' => 'COORD']],
        'responsable sans coordination' => [['fonction' => 'responsable', 'centre_id' => 'CENTRE']],
        'membre sans rattachement' => [['fonction' => 'membre']],
        'membre rattaché aux deux' => [['fonction' => 'membre', 'coordination_id' => 'COORD', 'centre_id' => 'CENTRE']],
    ])->throws(ValidationException::class);

    test('la base refuse un double rattachement', function () {
        $u = responsable();
        $u->update(['coordination_id' => Coordination::create(['nom' => 'A'])->id, 'centre_id' => Centre::factory()->create()->id]);
    })->throws(QueryException::class);
});

describe('membres créés par un responsable de coordination ou un directeur local', function () {
    beforeEach(function () {
        $this->coord = Coordination::create(['nom' => 'Jeunesse']);
        $this->chef = responsable(['coordination_id' => $this->coord->id, 'fonction' => 'responsable']);
    });

    test('le membre est rattaché à la coordination du créateur, au plus 3 comptes', function () {
        foreach (['a', 'b', 'c'] as $id) {
            [$m] = comptes()->creerMembre($this->chef, ['name' => strtoupper($id), 'identifiant' => $id]);
            expect($m->coordination_id)->toBe($this->coord->id)
                ->and($m->fonction)->toBe(Fonction::Membre)
                ->and($m->created_by)->toBe($this->chef->id)
                ->and($m->doit_changer_mot_de_passe)->toBeTrue();
        }

        expect(fn () => comptes()->creerMembre($this->chef, ['name' => 'D', 'identifiant' => 'd']))
            ->toThrow(RegleMetierException::class, 'limite de 3');
    });

    test('supprimer un membre libère une place', function () {
        foreach (['a', 'b', 'c'] as $id) {
            comptes()->creerMembre($this->chef, ['name' => $id, 'identifiant' => $id]);
        }
        comptes()->supprimer($this->chef, User::where('identifiant', 'a')->sole());

        [$m] = comptes()->creerMembre($this->chef, ['name' => 'D', 'identifiant' => 'd']);
        expect($m->exists)->toBeTrue();
    });

    test('un directeur local crée des membres de son centre', function () {
        $centre = Centre::factory()->create();
        $dl = responsable(['centre_id' => $centre->id, 'fonction' => 'directeur_local']);

        [$m] = comptes()->creerMembre($dl, ['name' => 'M', 'identifiant' => 'm']);
        expect($m->centre_id)->toBe($centre->id)->and($m->coordination_id)->toBeNull();
    });

    test('un adjoint ou un membre ne peut pas créer de comptes', function (string $fonction) {
        $u = responsable(['coordination_id' => $this->coord->id, 'fonction' => $fonction]);
        comptes()->creerMembre($u, ['name' => 'X', 'identifiant' => 'x']);
    })->with(['adjoint', 'membre'])->throws(AuthorizationException::class);

    test('il ne gère que ses propres membres, et jamais les rôles', function () {
        [$sien] = comptes()->creerMembre($this->chef, ['name' => 'S', 'identifiant' => 's']);
        $autre = responsable(['coordination_id' => $this->coord->id, 'fonction' => 'membre']);

        comptes()->desactiver($this->chef, $sien);
        expect($sien->fresh()->actif)->toBeFalse();

        expect(fn () => comptes()->desactiver($this->chef, $autre))->toThrow(AuthorizationException::class)
            ->and(fn () => comptes()->changerRole($this->chef, $sien, Role::Admin))->toThrow(AuthorizationException::class)
            ->and(fn () => comptes()->creer($this->chef, ['name' => 'Y', 'identifiant' => 'y', 'role' => 'admin']))->toThrow(AuthorizationException::class);
    });

    test('écran « Mes membres » : accès et création', function () {
        $this->actingAs(responsable(['coordination_id' => $this->coord->id, 'fonction' => 'adjoint']))->get('/membres')->assertForbidden();

        $this->actingAs($this->chef);
        Livewire::test(App\Livewire\Membres\Index::class)
            ->assertSee('3 compte(s) restant(s)')
            ->set('name', 'Nouveau Membre')
            ->set('identifiant', 'nouveau')
            ->call('creer')
            ->assertSee('Mot de passe provisoire de Nouveau Membre')
            ->assertSee('2 compte(s) restant(s)');
    });
});
