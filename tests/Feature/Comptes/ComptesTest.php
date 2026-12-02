<?php

use App\Actions\Comptes;
use App\Enums\Role;
use App\Exceptions\RegleMetierException;
use App\Livewire\Utilisateurs\Index;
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

    [$user, $provisoire] = comptes()->creer($admin, ['name' => 'Awa Koné', 'identifiant' => 'Awa.Kone', 'role' => 'responsable']);

    expect($user->identifiant)->toBe('awa.kone')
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
    $this->actingAs(admin())->get('/utilisateurs')->assertOk()->assertSee('Nouvel utilisateur');
});

test('création depuis l’écran : le mot de passe provisoire est affiché une fois', function () {
    $this->actingAs(admin());

    Livewire::test(Index::class)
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
