<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Organizer;
use App\Models\OrganizerAdmin;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OrganizerService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function getListOrganizer(array $filters = []): LengthAwarePaginator
    {
        $perPage = $filters['per_page'] ?? 15;
        $query = Organizer::query();

        if (isset($filters['search'])) {
            $query->where(function ($searchQuery) use ($filters) {
                $searchQuery->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('email', 'like', "%{$filters['search']}%");
            });
        }

        if (isset($filters['adminId'])) {
            $query->whereHas('admins', function ($adminQuery) use ($filters) {
                $adminQuery->where('admin_id', $filters['adminId']);
            });
        }

        $query->select(
            'id',
            'name',
            'logo',
            'description',
            'email',
            'phone_number',
            'updated_at',
            'created_at',
        );

        return $query->withCount(['admins', 'events'])->latest()->paginate($perPage);
    }

    /**
     * Detail organizer. Data pengelolaan (admin & event) hanya dimuat bila $withManagement true
     * (superadmin), karena endpoint ini publik dan memuat email admin.
     */
    public function getDetailOrganizer(string $id, bool $withManagement = false): Organizer
    {
        Log::info('OrganizerService: Fetching organizer details', ['id' => $id]);
        $organizer = Organizer::where('id', $id)
            ->when($withManagement, fn ($query) => $query
                ->withCount(['admins', 'events'])
                ->with([
                    'admins.user:id,name,email',
                    'events' => fn ($events) => $events
                        ->select('id', 'organizer_id', 'name', 'slug', 'start_date', 'end_date', 'start_location', 'status')
                        ->orderBy('start_date'),
                ]))
            ->first();
        if (! $organizer) {
            Log::warning('OrganizerService: Organizer not found', ['id' => $id]);
            throw new HttpResponseException(response()->json([
                'message' => 'Organizer tidak ditemukan',
            ], 404));
        }

        Log::info('OrganizerService: Organizer details fetched successfully', ['id' => $id]);

        return $organizer;
    }

    public function createOrganizer(string $userId, array $data, ?UploadedFile $photo = null): Organizer
    {
        Log::info('OrganizerService: Creating organizer', ['userId' => $userId]);
        if ($photo) {
            $data['logo'] = $photo->store('organizer', 'public');
        }

        $organizer = Organizer::create($data);
        Log::info('OrganizerService: Organizer created successfully', ['userId' => $userId, 'id' => $organizer->id]);

        return $organizer;
    }

    public function updateOrganizer(string $userId, string $id, array $data, ?UploadedFile $photo): Organizer
    {
        Log::info('OrganizerService: Updating organizer', ['userId' => $userId, 'id' => $id]);
        $organizer = $this->getDetailOrganizer($id);
        if ($photo) {
            if ($organizer->logo) {
                Storage::disk('public')->delete($organizer->logo);
                Log::info('OrganizerService: Old logo deleted', ['userId' => $userId, 'id' => $id]);
            }
            $data['logo'] = $photo->store('organizer', 'public');
            Log::info('OrganizerService: New logo uploaded', ['userId' => $userId, 'id' => $id]);
        }

        $organizer->update($data);
        Log::info('OrganizerService: Organizer updated successfully', ['userId' => $userId, 'id' => $id]);

        return $organizer;
    }

    public function deleteOrganizer(string $userId, string $id): Organizer
    {
        Log::info('OrganizerService: Deleting organizer', ['userId' => $userId, 'id' => $id]);
        $organizer = $this->getDetailOrganizer($id);
        if ($organizer->logo) {
            Storage::disk('public')->delete($organizer->logo);
            Log::info('OrganizerService: Old logo deleted', ['userId' => $userId, 'id' => $id]);
        }
        $organizer->delete();
        Log::info('OrganizerService: Organizer deleted successfully', ['userId' => $userId, 'id' => $id]);

        return $organizer;
    }

    public function getListOrganizerAdmins(string $userId, string $id, int $perPage = 10): LengthAwarePaginator
    {
        Log::info('OrganizerService: Fetching organizer admins', ['userId' => $userId, 'id' => $id]);

        $admins = OrganizerAdmin::with('user:id,name,email,avatar')
            ->where('organizer_id', $id)
            ->paginate($perPage);

        Log::info('OrganizerService: Organizer admins fetched successfully', ['userId' => $userId, 'id' => $id]);

        return $admins;
    }

    public function addOrganizerAdmin(string $userId, string $id, array $data): OrganizerAdmin
    {
        Log::info('OrganizerService: Adding organizer admin', ['userId' => $userId, 'id' => $id]);

        $user = User::where('id', $data['admin_id'])->first();
        if (! $user || ! $user->hasRole(UserRole::Admin->value)) {
            Log::warning('OrganizerService: User not found', ['userId' => $userId, 'id' => $id]);
            throw new HttpResponseException(response()->json([
                'message' => 'User tidak ditemukan atau bukan admin',
            ], 404));
        }

        if (OrganizerAdmin::where('organizer_id', $id)->where('admin_id', $data['admin_id'])->exists()) {
            Log::warning('OrganizerService: Organizer admin already exists', ['userId' => $userId, 'id' => $id]);
            throw new HttpResponseException(response()->json([
                'message' => 'Admin sudah menjadi admin di organizer ini',
            ], 409));
        }

        $admin = OrganizerAdmin::create([
            'organizer_id' => $id,
            'admin_id' => $data['admin_id'],
            'position' => $data['position'] ?? 'staff',
        ]);
        Log::info('OrganizerService: Organizer admin added successfully', ['userId' => $userId, 'id' => $id]);

        return $admin;

    }

    public function updateOrganizerAdminPosition(string $userId, string $id, string $adminId, array $data): OrganizerAdmin
    {
        Log::info('OrganizerService: Updating organizer admin position', ['userId' => $userId, 'id' => $id, 'adminId' => $adminId]);
        $admin = OrganizerAdmin::where('organizer_id', $id)->where('admin_id', $adminId)->first();
        if (! $admin) {
            Log::warning('OrganizerService: Organizer admin not found', ['userId' => $userId, 'id' => $id, 'adminId' => $adminId]);
            throw new HttpResponseException(response()->json([
                'message' => 'Admin tidak ditemukan',
            ], 404));
        }
        $admin->update([
            'position' => $data['position'],
        ]);
        Log::info('OrganizerService: Organizer admin position updated successfully', ['userId' => $userId, 'id' => $id]);

        return $admin;
    }

    public function deleteOrganizerAdmin(string $userId, string $id, string $adminId): OrganizerAdmin
    {
        Log::info('OrganizerService: Deleting organizer admin', ['userId' => $userId, 'id' => $id]);
        $admin = OrganizerAdmin::where('organizer_id', $id)->where('admin_id', $adminId)->first();
        if (! $admin) {
            Log::warning('OrganizerService: Organizer admin not found', ['userId' => $userId, 'id' => $id]);
            throw new HttpResponseException(response()->json([
                'message' => 'Admin tidak ditemukan',
            ], 404));
        }
        $admin->delete();
        Log::info('OrganizerService: Organizer admin deleted successfully', ['userId' => $userId, 'id' => $id]);

        return $admin;
    }

    public function checkAdminInOrganizer(string $adminId): bool
    {
        Log::info('OrganizerService: Checking admin in organizer', ['adminId' => $adminId]);
        $organizerAdmins = OrganizerAdmin::where('admin_id', $adminId)->exists();
        Log::info('OrganizerService: Admin checked successfully', ['adminId' => $adminId]);

        return $organizerAdmins;
    }
}
