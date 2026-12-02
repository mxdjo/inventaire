<?php

use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('à la première connexion, toute page renvoie vers le changement de mot de passe', function () {
    $user = User::factory()->premiereConnexion()->create();

    $this->actingAs($user)->get('/')->assertRedirect('/mot-de-passe');
    $this->actingAs($user)->get('/mot-de-passe')->assertOk()->assertSee('Choisissez votre mot de passe');
});

test('une requête JSON est refusée tant que le mot de passe n’est pas changé', function () {
    $user = User::factory()->premiereConnexion()->create();

    $this->actingAs($user)->getJson('/')->assertForbidden();
});

test('changer son mot de passe lève l’obligation et est journalisé', function () {
    $user = User::factory()->premiereConnexion()->create();

    $this->actingAs($user)->put('/mot-de-passe', [
        'current_password' => 'motdepasse123',
        'password' => 'NouveauSecret42',
        'password_confirmation' => 'NouveauSecret42',
    ])->assertSessionHasNoErrors()->assertRedirect('/');

    $user->refresh();
    expect($user->doit_changer_mot_de_passe)->toBeFalse()
        ->and(Hash::check('NouveauSecret42', $user->password))->toBeTrue();

    $this->actingAs($user)->get('/materiels')->assertOk();

    expect(Journal::where('action', 'Mot de passe changé')->where('acteur_id', $user->id)->exists())->toBeTrue();
});

test('le mot de passe actuel est exigé', function () {
    $user = User::factory()->premiereConnexion()->create();

    $this->actingAs($user)->put('/mot-de-passe', [
        'current_password' => 'mauvais',
        'password' => 'NouveauSecret42',
        'password_confirmation' => 'NouveauSecret42',
    ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

    expect($user->fresh()->doit_changer_mot_de_passe)->toBeTrue();
});

test('le nouveau mot de passe doit être robuste et différent de l’actuel', function (string $nouveau) {
    $user = responsable();

    $this->actingAs($user)->put('/mot-de-passe', [
        'current_password' => 'motdepasse123',
        'password' => $nouveau,
        'password_confirmation' => $nouveau,
    ])->assertSessionHasErrorsIn('updatePassword', 'password');
})->with([
    'trop court' => 'abc123',
    'sans chiffre' => 'abcdefghijkl',
    'sans lettre' => '123456789012',
    'identique' => 'motdepasse123',
]);
