<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Database\Seeders\Concerns\CreatesDemoAssets;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    use CreatesDemoAssets;

    public const ADMIN_COUNT = 8;

    public const RUNNER_COUNT = 60;

    private const COLORS = ['#1d4ed8', '#0f766e', '#b45309', '#7c3aed', '#be123c', '#047857', '#0369a1', '#a21caf'];

    private Generator $faker;

    private \DateTimeInterface $now;

    public function run(): void
    {
        $this->faker = Factory::create('id_ID');
        $this->faker->seed(2026);
        $this->now = now();
        $password = Hash::make('password');

        $this->seedAdmins($password);
        $this->seedRunners($password);
        $this->seedOrganizers();
    }

    private function seedAdmins(string $password): void
    {
        $users = [
            ['Super Admin', 'superadmin@example.com', UserRole::SuperAdmin->value, 'super-admin'],
            ['Event Admin', 'admin@example.com', UserRole::Admin->value, 'event-admin'],
            ['Demo Runner', 'runner@example.com', UserRole::Runner->value, 'demo-runner'],
            ['Demo Admin', 'admin2@example.com', UserRole::Admin->value, 'demo-admin'],
        ];
        for ($i = 3; $i <= self::ADMIN_COUNT; $i++) {
            $users[] = [$this->faker->name(), "admin{$i}@example.com", UserRole::Admin->value, "admin-{$i}"];
        }

        foreach ($users as [$name, $email, $role, $slug]) {
            $this->insertUser($name, $email, $role, $slug, $password, null);
        }
    }

    private function seedRunners(string $password): void
    {
        $demoRunnerId = $this->userId('runner@example.com');
        $this->insertRunnerProfile($demoRunnerId, 'male', '1995-05-15', '3273011505950001', 'O', 'Demo Emergency Contact', 'Sibling', '081234567890');
        DB::table('accounts')->insert([
            'user_id' => $demoRunnerId, 'provider' => 'google', 'provider_account_id' => 'seed-google-account-'.$demoRunnerId,
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);

        for ($i = 1; $i <= self::RUNNER_COUNT; $i++) {
            $gender = $this->faker->randomElement(['male', 'female']);
            $id = $this->insertUser(
                $this->faker->name($gender),
                "runner{$i}@example.com",
                UserRole::Runner->value,
                "runner-{$i}",
                $password,
                '0821'.sprintf('%08d', $i)
            );
            $birth = $this->faker->dateTimeBetween('-55 years', '-18 years');

            $this->insertRunnerProfile(
                $id,
                $gender,
                $birth->format('Y-m-d'),
                $this->faker->numerify('3273##'.$birth->format('dmy').'####'),
                $this->faker->randomElement(['A', 'B', 'AB', 'O']),
                $this->faker->name(),
                $this->faker->randomElement(['Sibling', 'Parent', 'Spouse', 'Friend', 'Relative']),
                '0857'.sprintf('%08d', $i)
            );

            if ($i % 3 === 0) {
                DB::table('accounts')->insert([
                    'user_id' => $id, 'provider' => 'google', 'provider_account_id' => 'seed-google-account-'.$id,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }
    }

    private function seedOrganizers(): void
    {
        $organizers = [
            ['Jatrilrun Organizer', 'organizer@example.com', 'organizer-1', 'Organizer demo untuk pengembangan dan pengujian.'],
            ['Nusantara Trail Community', 'organizer2@example.com', 'organizer-2', 'Komunitas trail run lintas pegunungan Nusantara.'],
            ['Borneo Run Club', 'organizer3@example.com', 'organizer-3', 'Penyelenggara event lari di Kalimantan dan sekitarnya.'],
            ['Bali Endurance Sports', 'organizer4@example.com', 'organizer-4', 'Event ketahanan dan ultra marathon di Bali.'],
            ['Priangan Adventure', 'organizer5@example.com', 'organizer-5', 'Event petualangan dan trail di tanah Priangan.'],
            ['Kota Lama Runners', 'organizer6@example.com', 'organizer-6', 'Event road run perkotaan dan virtual challenge.'],
        ];
        $positions = ['Event Manager', 'Race Director', 'Operations Lead'];
        $adminEmails = ['admin@example.com', 'admin2@example.com'];
        for ($i = 3; $i <= self::ADMIN_COUNT; $i++) {
            $adminEmails[] = "admin{$i}@example.com";
        }

        foreach ($organizers as $index => [$name, $email, $slug, $description]) {
            $organizerId = (string) Str::uuid();
            DB::table('organizers')->insert([
                'id' => $organizerId,
                'name' => $name,
                'logo' => $this->squareAsset('images/organizers/'.$slug.'.svg', self::COLORS[$index % count(self::COLORS)], strtoupper(substr($name, 0, 1))),
                'description' => $description,
                'email' => $email,
                'phone_number' => '0812'.sprintf('%08d', 3400 + $index),
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $admins = $index === 0
                ? ['admin@example.com', 'admin2@example.com']
                : [$adminEmails[($index * 2) % count($adminEmails)], $adminEmails[($index * 2 + 1) % count($adminEmails)]];
            foreach (array_values(array_unique($admins)) as $position => $adminEmail) {
                DB::table('organizer_admins')->insert([
                    'id' => (string) Str::uuid(),
                    'organizer_id' => $organizerId,
                    'admin_id' => $this->userId($adminEmail),
                    'position' => $positions[$position % count($positions)],
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);
            }
        }
    }

    private function insertUser(string $name, string $email, string $role, string $slug, string $password, ?string $phone): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'email_verified_at' => $this->now,
            'password' => $password,
            'role' => $role,
            'profile_status' => true,
            'avatar' => $this->squareAsset('images/avatars/'.$slug.'.svg', self::COLORS[crc32($slug) % count(self::COLORS)], strtoupper(substr($name, 0, 1))),
            'phone_number' => $phone,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);

        return $id;
    }

    private function insertRunnerProfile(string $id, string $gender, string $birth, string $idCard, string $bloodType, string $contactName, string $relationship, string $contactPhone): void
    {
        DB::table('runners')->insert([
            'id' => $id,
            'gender' => $gender,
            'date_of_birth' => $birth,
            'id_card' => $idCard,
            'type_id_card' => 'ktp',
            'blood_type' => $bloodType,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
        DB::table('emergency_contacts')->insert([
            'id' => (string) Str::uuid(),
            'runner_id' => $id,
            'contact_name' => $contactName,
            'relationship' => $relationship,
            'phone_number' => $contactPhone,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
    }

    private function userId(string $email): string
    {
        return (string) DB::table('users')->where('email', $email)->value('id');
    }
}
