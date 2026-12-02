<?php

namespace Database\Factories;

use App\Enums\Etat;
use App\Enums\TypeMateriel;
use App\Models\Centre;
use App\Models\Materiel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Materiel>
 */
class MaterielFactory extends Factory
{
    public function definition(): array
    {
        return [
            'centre_id' => Centre::factory(),
            'type' => TypeMateriel::Mobilier,
            'designation' => fake()->randomElement(['Chaise', 'Table', 'Armoire', 'Ventilateur', 'Climatiseur', 'Imprimante']),
            'emplacement' => fake()->randomElement(['Salle 1', 'Salle 2', 'Bureau', 'Réfectoire']),
            'responsable_id' => null,
            'quantite' => fake()->numberBetween(1, 20),
            'etat' => Etat::Bon,
            'enregistre_par' => User::factory()->admin(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Materiel $m) => $m->refresh());
    }

    public function pour(User $responsable): static
    {
        return $this->state(['responsable_id' => $responsable->id]);
    }
}
