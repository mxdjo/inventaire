<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'identifiant' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('motdepasse123'),
            'role' => Role::Responsable,
            'actif' => true,
            'doit_changer_mot_de_passe' => false,
        ];
    }

    /** Recharge depuis la base pour obtenir toutes les colonnes (valeurs par défaut comprises). */
    public function configure(): static
    {
        return $this->afterCreating(fn (User $user) => $user->refresh());
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    public function premiereConnexion(): static
    {
        return $this->state(['doit_changer_mot_de_passe' => true]);
    }

    public function inactif(): static
    {
        return $this->state(['actif' => false]);
    }
}
