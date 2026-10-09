<?php

namespace Database\Factories;

use App\Models\Organizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organizer>
 */
class OrganizerFactory extends Factory
{
    protected $model = Organizer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'logo' => null,
            'description' => fake()->paragraph(),
            'email' => fake()->unique()->safeEmail(),
            'phone_number' => fake()->numerify('08##########'),
        ];
    }
}
