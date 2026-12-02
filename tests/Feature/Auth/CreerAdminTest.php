<?php

use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('aucun compte n’existe après les migrations', function () {
    expect(User::count())->toBe(0);
});

test('le seeder refuse de s’exécuter en production', function () {
    app()['env'] = 'production';

    (new DatabaseSeeder)->run();
})->throws(RuntimeException::class);

test('eck:creer-admin crée un administrateur et le journalise', function () {
    $this->artisan('eck:creer-admin', ['--nom' => 'Mario Fadegnon', '--identifiant' => 'Mario'])
        ->expectsQuestion('Mot de passe (10 caractères minimum, lettres et chiffres)', 'SecretSolide42')
        ->expectsQuestion('Confirmez le mot de passe', 'SecretSolide42')
        ->assertSuccessful();

    $admin = User::sole();
    expect($admin->identifiant)->toBe('mario')
        ->and($admin->role)->toBe(Role::Admin)
        ->and($admin->doit_changer_mot_de_passe)->toBeFalse()
        ->and($admin->password)->not->toBe('SecretSolide42');

    $entree = Journal::sole();
    expect($entree->action)->toBe('Compte créé')
        ->and($entree->acteur_nom)->toBe('Système');
});

test('eck:creer-admin refuse un mot de passe faible', function () {
    $this->artisan('eck:creer-admin', ['--nom' => 'X', '--identifiant' => 'x'])
        ->expectsQuestion('Mot de passe (10 caractères minimum, lettres et chiffres)', 'court')
        ->expectsQuestion('Confirmez le mot de passe', 'court')
        ->assertFailed();

    expect(User::count())->toBe(0);
});

test('eck:creer-admin refuse un identifiant déjà pris', function () {
    responsable(['identifiant' => 'mario']);

    $this->artisan('eck:creer-admin', ['--nom' => 'Autre', '--identifiant' => 'MARIO'])
        ->expectsQuestion('Mot de passe (10 caractères minimum, lettres et chiffres)', 'SecretSolide42')
        ->expectsQuestion('Confirmez le mot de passe', 'SecretSolide42')
        ->assertFailed();

    expect(User::count())->toBe(1);
});
