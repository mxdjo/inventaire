<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

function admin(array $attributs = []): User
{
    return User::factory()->create(['role' => Role::Admin, ...$attributs]);
}

function responsable(array $attributs = []): User
{
    return User::factory()->create(['role' => Role::Responsable, ...$attributs]);
}

/** Lit le fichier xlsx d'une réponse de téléchargement et renvoie ses lignes. */
function lignesExcel(TestResponse $reponse): array
{
    $fichier = $reponse->baseResponse->getFile()->getPathname();

    return IOFactory::load($fichier)->getActiveSheet()->toArray();
}
