<?php

use App\Enums\ActionJournal;
use App\Models\Journal;
use App\Services\Journal as ServiceJournal;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function uneEntree(): Journal
{
    return app(ServiceJournal::class)->enregistrer(ActionJournal::CentreCree, 'Centre de test', acteur: admin());
}

test('le service enregistre une entrée horodatée par la base', function () {
    $entree = uneEntree();

    expect($entree->created_at)->not->toBeNull()
        ->and($entree->action)->toBe('Centre créé')
        ->and($entree->acteur_nom)->not->toBe('Système');
});

test('l’application ne peut pas fixer l’horodatage', function () {
    Journal::create(['acteur_nom' => 'Test', 'action' => 'Export', 'created_at' => '2000-01-01 00:00:00']);
})->throws(MassAssignmentException::class);

test('la base impose son horodatage, même en SQL direct', function () {
    DB::table('journal')->insert(['acteur_nom' => 'Test', 'action' => 'Export', 'created_at' => '2000-01-01 00:00:00']);

    expect(Journal::sole()->created_at->year)->not->toBe(2000);
});

test('le modèle refuse la modification', function () {
    $entree = uneEntree();
    $entree->detail = 'falsifié';
    $entree->save();
})->throws(LogicException::class);

test('le modèle refuse la suppression', function () {
    uneEntree()->delete();
})->throws(LogicException::class);

test('la base refuse un UPDATE SQL direct', function () {
    uneEntree();
    DB::update("UPDATE journal SET detail = 'falsifié'");
})->throws(QueryException::class, 'ajout seul');

test('la base refuse un DELETE SQL direct', function () {
    uneEntree();
    DB::delete('DELETE FROM journal');
})->throws(QueryException::class, 'ajout seul');

test('la base refuse un TRUNCATE', function () {
    uneEntree();
    DB::statement('TRUNCATE journal');
})->throws(QueryException::class, 'ajout seul');
