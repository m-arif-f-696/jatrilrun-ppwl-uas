<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class AdminService
{
    /**
     * @param  array{search?: string, per_page?: int}  $filters
     */
    public function getListAdmin(array $filters = []): LengthAwarePaginator
    {
        $perPage = $filters['per_page'] ?? 15;
        $search = $filters['search'] ?? null;

        return User::query()
            ->where('role', UserRole::Admin->value)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($perPage);
    }

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function createAdmin(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => UserRole::Admin->value,
            'profile_status' => 1,
        ]);
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    /**
     * Event (id & nama saja) yang belum dikelola oleh admin tersebut.
     *
     * @param  array{search?: string, per_page?: int}  $filters
     */
    public function getAvailableEvents(string $adminId, array $filters = []): LengthAwarePaginator
    {
        $this->findAdmin($adminId);

        $perPage = $filters['per_page'] ?? 50;
        $search = $filters['search'] ?? null;

        return Event::query()
            ->select('id', 'name')
            ->whereDoesntHave('admins', fn ($query) => $query->where('admin_id', $adminId))
            ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * Organizer (id & nama saja) yang belum diikuti oleh admin tersebut.
     *
     * @param  array{search?: string, per_page?: int}  $filters
     */
    public function getAvailableOrganizers(string $adminId, array $filters = []): LengthAwarePaginator
    {
        $this->findAdmin($adminId);

        $perPage = $filters['per_page'] ?? 50;
        $search = $filters['search'] ?? null;

        return Organizer::query()
            ->select('id', 'name')
            ->whereDoesntHave('admins', fn ($query) => $query->where('admin_id', $adminId))
            ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($perPage);
    }

    private function findAdmin(string $id): User
    {
        $admin = User::query()
            ->where('role', UserRole::Admin->value)
            ->find($id);

        if (! $admin) {
            throw new HttpResponseException(response()->json([
                'message' => 'Admin tidak ditemukan',
            ], 404));
        }

        return $admin;
    }

    /**
     * @param  array{name?: string, email?: string, password?: string|null}  $data
     */
    public function updateAdmin(string $id, array $data): User
    {
        $admin = $this->findAdmin($id);

        $attributes = array_intersect_key($data, array_flip(['name', 'email']));

        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }

        $admin->update($attributes);

        return $admin;
    }

    public function getDetailAdmin(string $id): User
    {
        $admin = User::query()
            ->where('role', UserRole::Admin->value)
            ->with([
                'eventAdmins.event:id,name,slug,organizer_id,status,start_date',
                'organizerAdmins.organizer:id,name,logo',
            ])
            ->find($id);

        if (! $admin) {
            throw new HttpResponseException(response()->json([
                'message' => 'Admin tidak ditemukan',
            ], 404));
        }

        return $admin;
    }
}
