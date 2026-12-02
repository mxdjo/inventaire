<?php

use App\Actions\Comptes;
use App\Actions\Coordinations;
use App\Enums\FonctionCoordination;
use App\Enums\Role;
use App\Exceptions\RegleMetierException;
use App\Livewire\Utilisateurs\Index;
use App\Models\Coordination;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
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
        ->set('coordination_id', (string) $coord->id)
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

    comptes()->changerRattachement(admin(), $cible, $b->id, FonctionCoordination::Responsable);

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
