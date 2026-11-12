<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Database\Seeders\Concerns\CreatesDemoAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    use CreatesDemoAssets;

    public function run(): void
    {
        $now = now();
        $password = Hash::make('password');
        $users = [
            ['Super Admin', 'superadmin@example.com', UserRole::SuperAdmin->value, 'super-admin'],
            ['Event Admin', 'admin@example.com', UserRole::Admin->value, 'event-admin'],
            ['Demo Runner', 'runner@example.com', UserRole::Runner->value, 'demo-runner'],
            ['Demo Admin', 'admin2@example.com', UserRole::Admin->value, 'demo-admin'],
        ];

        foreach ($users as [$name, $email, $role, $slug]) {
            $id = (string) Str::uuid();
            DB::table('users')->insert([
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'email_verified_at' => $now,
                'password' => $password,
                'role' => $role,
                'profile_status' => true,
                'avatar' => $this->asset('images/avatars/'.$slug.'.svg', '#1d4ed8', strtoupper(substr($name, 0, 1))),
                'phone_number' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $runnerId = $this->userId('runner@example.com');
        DB::table('runners')->insert([
            'id' => $runnerId,
            'gender' => 'male',
            'date_of_birth' => '1995-05-15',
            'id_card' => '3273011505950001',
            'type_id_card' => 'ktp',
            'blood_type' => 'O',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('emergency_contacts')->insert([
            'id' => (string) Str::uuid(),
            'runner_id' => $runnerId,
            'contact_name' => 'Demo Emergency Contact',
            'relationship' => 'Sibling',
            'phone_number' => '081234567890',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('accounts')->insert([
            'user_id' => $runnerId,
            'provider' => 'google',
            'provider_account_id' => 'seed-google-account-'.$runnerId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $organizerId = (string) Str::uuid();
        DB::table('organizers')->insert([
            'id' => $organizerId,
            'name' => 'Jatrilrun Organizer',
            'logo' => $this->asset('images/organizers/jatrilrun-organizer.svg', '#2563eb', 'J'),
            'description' => 'Organizer demo untuk pengembangan dan pengujian.',
            'email' => 'organizer@example.com',
            'phone_number' => '081234567891',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('organizer_admins')->insert([
            'id' => (string) Str::uuid(),
            'organizer_id' => $organizerId,
            'admin_id' => $this->userId('admin@example.com'),
            'position' => 'Event Manager',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function userId(string $email): string
    {
        return (string) DB::table('users')->where('email', $email)->value('id');
    }
}
