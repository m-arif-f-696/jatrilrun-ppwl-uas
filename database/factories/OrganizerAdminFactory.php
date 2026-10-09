<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Organizer;
use App\Models\OrganizerAdmin;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizerAdmin>
 */
class OrganizerAdminFactory extends Factory
{
    protected $model = OrganizerAdmin::class;

    public function definition(): array
    {
        return [
            'organizer_id' => Organizer::factory(),
            'admin_id' => User::factory()->state([
                'role' => UserRole::Admin->value,
            ]),
            'position' => fake()->jobTitle(),
        ];
    }
}
