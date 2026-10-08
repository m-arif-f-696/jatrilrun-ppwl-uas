<?php

namespace Database\Factories;

use App\Models\Runner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Runner>
 */
class RunnerFactory extends Factory
{
    protected $model = Runner::class;

    public function definition(): array
    {
        return [
            'id' => User::factory(),
            'gender' => fake()->randomElement(['male', 'female']),
            'date_of_birth' => fake()->date('Y-m-d', '-20 years'),
            'id_card' => fake()->numerify('320################'),
            'type_id_card' => fake()->randomElement(['ktp', 'sim']),
            'blood_type' => fake()->randomElement(['A', 'B', 'AB', 'O']),
        ];
    }
}
