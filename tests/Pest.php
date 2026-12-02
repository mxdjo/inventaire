<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
