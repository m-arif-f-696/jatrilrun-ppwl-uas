<?php

namespace App\Services;

use App\Models\Runner;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProfileService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function getProfileRunner(string $userId): Runner
    {
        Log::info('ProfileService: Fetching runner profile', ['user_id' => $userId]);

        $runner = Runner::with(['user', 'emergencyContacts'])
            ->where('id', $userId)
            ->first();

        if (! $runner) {
            Log::warning('ProfileService: Runner user not found', ['user_id' => $userId]);
            throw new HttpResponseException(response()->json([
                'message' => 'Runner tidak ditemukan',
            ], 404));
        }

        Log::info('ProfileService: Runner profile fetched successfully', ['user_id' => $userId]);

        return $runner;
    }

    public function createProfileRunner(string $userId, array $data): Runner
    {
        Log::info('ProfileService: Creating runner profile', ['user_id' => $userId]);

        return DB::transaction(function () use ($userId, $data) {
            $user = User::where('id', $userId)->first();

            if (! $user) {
                Log::warning('ProfileService: User not found for profile creation', ['user_id' => $userId]);
                throw new HttpResponseException(response()->json([
                    'message' => 'User tidak ditemukan',
                ], 404));
            }

            // check apakah user sudah punya runner profile
            $runner = Runner::where('id', $userId)->first();
            if ($runner) {
                Log::warning('ProfileService: Runner profile already exists', ['user_id' => $userId]);
                throw new HttpResponseException(response()->json([
                    'message' => 'Profile runner sudah ada',
                ], 409));
            }

            // tambah data ke runner
            $runner = Runner::create(array_filter([
                'id' => $userId,
                'gender' => $data['gender'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'id_card' => $data['id_card'] ?? null,
                'type_id_card' => $data['type_id_card'] ?? 'ktp',
                'blood_type' => $data['blood_type'] ?? null,
            ], fn ($value) => ! is_null($value)));

            // tambah data ke user
            $user->update(array_filter([
                'phone_number' => $data['phone_number'] ?? null,
                'profile_status' => true,
            ], fn ($value) => ! is_null($value)));

            // tambah data ke emergency contact
            if (isset($data['emergency_contacts']) && is_array($data['emergency_contacts'])) {
                $this->massInsertEmergencyContacts($runner, $data['emergency_contacts']);
            }

            Log::info('ProfileService: Runner profile created successfully', ['user_id' => $userId, 'runner_id' => $runner->id]);

            return $runner->load('user', 'emergencyContacts');
        });
    }

    public function updateProfileRunner(string $userId, array $data): Runner
    {
        Log::info('ProfileService: Updating runner profile', ['user_id' => $userId]);

        return DB::transaction(function () use ($userId, $data) {

            $runner = Runner::with('user')->find($userId);

            if (! $runner) {
                Log::warning('ProfileService: Runner not found for profile update', ['user_id' => $userId]);
                throw new HttpResponseException(response()->json([
                    'message' => 'Runner tidak ditemukan',
                ], 404));
            }

            // update data runner
            $runner->update(array_filter([
                'gender' => $data['gender'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'id_card' => $data['id_card'] ?? null,
                'type_id_card' => $data['type_id_card'] ?? null,
                'blood_type' => $data['blood_type'] ?? null,
            ], fn ($value) => ! is_null($value)));

            // Update User data

            if (isset($data['name']) || isset($data['phone_number'])) {
                $runner->user->update(array_filter([
                    'name' => $data['name'] ?? null,
                    'phone_number' => $data['phone_number'] ?? null,
                ], fn ($value) => ! is_null($value)));
            }

            // Handle Emergency Contacts
            if (isset($data['emergency_contacts']) && is_array($data['emergency_contacts'])) {
                // delete kontak lama
                $runner->emergencyContacts()->delete();

                // insert data kontak baru
                $this->massInsertEmergencyContacts($runner, $data['emergency_contacts']);
            }

            Log::info('ProfileService: Runner profile updated successfully', ['user_id' => $userId]);

            // kembalikan data yang sudah diupdate
            return $runner->load('user', 'emergencyContacts');
        });
    }

    private function massInsertEmergencyContacts(Runner $runner, array $data): void
    {
        $now = now();
        $contactsToInsert = array_map(function ($contact) use ($runner, $now) {
            return [
                'id' => (string) Str::uuid(),
                'runner_id' => $runner->id,
                'contact_name' => $contact['contact_name'],
                'relationship' => $contact['relationship'],
                'phone_number' => $contact['phone_number'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $data);

        if (! empty($contactsToInsert)) {
            DB::table('emergency_contacts')->insert($contactsToInsert);
        }
    }
}
