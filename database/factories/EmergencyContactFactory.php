<?php

namespace Database\Factories;

use App\Models\EmergencyContact;
use App\Models\Runner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmergencyContact>
 */
class EmergencyContactFactory extends Factory
{
    protected $model = EmergencyContact::class;

    public function definition(): array
    {
        return [
            'runner_id' => Runner::factory(),
            'contact_name' => fake()->name(),
            'relationship' => fake()->randomElement(['Parent', 'Spouse', 'Sibling', 'Friend']),
            'phone_number' => fake()->phoneNumber(),
        ];
    }
}
