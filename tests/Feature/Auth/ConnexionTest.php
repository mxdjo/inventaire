<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('la page de connexion s’affiche', function () {
    $this->get('/login')->assertOk()->assertSee('Identifiant');
});

test('un visiteur non connecté est renvoyé vers la connexion', function () {
    $this->get('/')->assertRedirect('/login');
});

test('connexion par identifiant, insensible à la casse et aux espaces', function () {
    $user = responsable(['identifiant' => 'awa.kone']);

    $this->post('/login', ['identifiant' => '  Awa.KONE ', 'password' => 'motdepasse123'])
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->derniere_connexion_at)->not->toBeNull();
});

test('mauvais mot de passe : message générique', function () {
    responsable(['identifiant' => 'awa']);

    $this->post('/login', ['identifiant' => 'awa', 'password' => 'faux'])
        ->assertSessionHasErrors(['identifiant' => 'Identifiant ou mot de passe incorrect.']);

    $this->assertGuest();
});

test('un compte désactivé ne peut pas se connecter', function () {
    User::factory()->inactif()->create(['identifiant' => 'inactif']);

    $this->post('/login', ['identifiant' => 'inactif', 'password' => 'motdepasse123'])
        ->assertSessionHasErrors('identifiant');

    $this->assertGuest();
});

test('un compte supprimé ne peut pas se connecter', function () {
    responsable(['identifiant' => 'parti'])->delete();

    $this->post('/login', ['identifiant' => 'parti', 'password' => 'motdepasse123'])
        ->assertSessionHasErrors('identifiant');

    $this->assertGuest();
});

test('un compte désactivé pendant la session est déconnecté à la requête suivante', function () {
    $user = responsable();
    $this->actingAs($user)->get('/materiels')->assertOk();

    $user->update(['actif' => false]);

    $this->get('/')->assertRedirect('/login');
    $this->assertGuest();
});

test('les tentatives de connexion sont limitées', function () {
    responsable(['identifiant' => 'cible']);

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['identifiant' => 'cible', 'password' => 'faux']);
    }

    $this->post('/login', ['identifiant' => 'cible', 'password' => 'motdepasse123'])
        ->assertStatus(429);

    $this->assertGuest();
});

test('les mots de passe sont hachés en Argon2id', function () {
    $user = responsable();

    expect(Hash::info($user->password)['algoName'])->toBe('argon2id');
});

test('la déconnexion fonctionne', function () {
    $this->actingAs(responsable())->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

test('l’inscription publique et la réinitialisation par e-mail n’existent pas', function () {
    $this->get('/register')->assertNotFound();
    $this->get('/forgot-password')->assertNotFound();
});

test('la session expire après 120 minutes d’inactivité', function () {
    expect(config('session.lifetime'))->toBe(120)
        ->and(config('session.expire_on_close'))->toBeFalse();
});

test('les routes Fortify inutilisées n’existent pas', function () {
    $this->actingAs(responsable());
    $this->get('/user/confirm-password')->assertNotFound();
    $this->put('/user/password')->assertNotFound();
});
