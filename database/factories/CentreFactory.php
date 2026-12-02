<?php

namespace Database\Factories;

use App\Models\Centre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Centre>
 */
class CentreFactory extends Factory
{
    public function definition(): array
    {
        $nom = 'Centre ECK '.fake()->unique()->city();

        return [
            'nom' => $nom,
            'code_court' => strtoupper(fake()->unique()->lexify('????')),
        ];
    }
}
