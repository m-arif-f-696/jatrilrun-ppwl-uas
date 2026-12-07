<?php

namespace App\Services\Event;

use App\Models\Category;
use App\Models\CategoryType;
use App\Models\User;
use App\Services\Registration\CategoryQuotaService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CategoryService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        protected MandatoryGearService $gearService,
        protected RouteService $routeService,
        protected CategoryQuotaService $categoryQuotaService
    ) {
        //
    }

    public function createCategories(array $categoriesData, string $eventId): array
    {
        Log::info('EventCategoryService: Creating category', [
            'data' => $categoriesData,
            'eventId' => $eventId,
        ]);

        $createdCategories = [];

        foreach ($categoriesData as $categoryInput) {
            $maxParticipant = $categoryInput['max_participant'] ?? $categoryInput['quota'] ?? null;

            // 1. Simpan Category
            $category = Category::create([
                'event_id' => $eventId,
                'category_type_id' => $categoryInput['category_type_id'] ?? null,
                'price' => $categoryInput['price'] ?? null,
                'max_participant' => $maxParticipant,
                'quota' => $maxParticipant,
            ]);

            // 2. Simpan Mandatory Gear dengan membawa $category->id dan $eventId
            if (! empty($categoryInput['mandatory_gears'])) {
                $this->gearService->createMandatoryGears(
                    $categoryInput['mandatory_gears'],
                    $eventId,
                    $category->id
                );
            }

            if (! empty($categoryInput['route'])) {
                $route = array_is_list($categoryInput['route'])
                    ? ($categoryInput['route'][0] ?? [])
                    : $categoryInput['route'];

                $this->routeService->createRoute($route, $category->id);
            }

            $createdCategories[] = $category;
        }

        Log::info('EventCategoryService: Category created successfully', [
            'eventId' => $eventId,
        ]);

        return $createdCategories;
    }

    public function getCategoriesById(string $id, ?User $user): Category
    {
        Log::info('CategoryService: Get category by id', [
            'categoryId' => $id,
            'userId' => $user?->id,
        ]);

        $category = Category::visibleTo($user)
            ->with(['categoryType:id,name,color',
                'event:id,slug,name,type,status,start_date,end_date,start_location,registration_open_at,registration_close_at',
                'mandatoryGears',
                'routeProfiles',
                'routeProfiles.checkpoints'])
            ->find($id);

        if (! $category) {
            Log::warning('CategoryService: Category not found or not visible to user', [
                'categoryId' => $id,
                'userId' => $user?->id,
            ]);
            throw new HttpResponseException(response()->json([
                'message' => 'Kategori tidak ditemukan atau tidak dapat diakses oleh pengguna ini',
            ], 404));
        }

        Log::info('CategoryService: Category retrieved successfully', [
            'categoryId' => $id,
            'userId' => $user?->id,
        ]);

        if ($category->max_participant !== null) {
            $category->quota = $this->categoryQuotaService->remainingQuota($category->id, $category->max_participant);
        }

        return $category;
    }

    public function getCategoryById(string $id): Category
    {
        $category = Category::with('categoryType')
            ->find($id);

        if (! $category) {
            Log::warning('CategoryService: Category not found', [
                'categoryId' => $id,
            ]);
            throw new HttpResponseException(response()->json([
                'message' => 'Kategori tidak ditemukan',
            ], 404));
        }

        return $category;
    }

    public function updateCategory(string $id, array $data): Category
    {
        Log::info('CategoryService: Updating category', [
            'categoryId' => $id,
        ]);

        $category = $this->getCategoryById($id);

        DB::transaction(function () use ($category, $data): void {
            $lockedCategory = Category::query()->lockForUpdate()->find($category->id);

            if (! $lockedCategory) {
                return;
            }

            $hasMandatoryGears = array_key_exists('mandatory_gears', $data);
            $mandatoryGears = $data['mandatory_gears'] ?? [];
            unset($data['mandatory_gears']);

            // max_participant bersifat statis; jika client mengirim quota tanpa max_participant, anggap sebagai max_participant baru.
            if (! array_key_exists('max_participant', $data) && array_key_exists('quota', $data)) {
                $data['max_participant'] = $data['quota'];
            }
            unset($data['quota']);

            if (array_key_exists('max_participant', $data) && $data['max_participant'] !== null) {
                $usedQuota = $this->categoryQuotaService->usedQuota($lockedCategory->id);

                if ((int) $data['max_participant'] < $usedQuota) {
                    throw new HttpResponseException(response()->json([
                        'message' => "Max kuota tidak boleh kurang dari jumlah peserta yang sudah terdaftar ({$usedQuota}).",
                        'errors' => [
                            'max_participant' => [
                                "Max kuota tidak boleh kurang dari jumlah peserta yang sudah terdaftar ({$usedQuota}).",
                            ],
                        ],
                    ], 422));
                }
            }

            if ($data !== []) {
                $lockedCategory->update($data);
            }

            $this->categoryQuotaService->syncQuota($lockedCategory->id);

            if ($hasMandatoryGears) {
                $this->gearService->syncMandatoryGears(
                    $mandatoryGears ?? [],
                    $lockedCategory->event_id,
                    $lockedCategory->id
                );
            }
        });

        Log::info('CategoryService: Category updated successfully', [
            'categoryId' => $id,
        ]);

        return $category->refresh();
    }

    public function deleteCategory(string $id): void // masih  perlu dipertimbangkan apakah perlu dihapus atau tidak, karena bisa jadi ada data yang terkait dengan category ini
    {
        Log::info('CategoryService: Deleting category', [
            'categoryId' => $id,
        ]);

        $category = $this->getCategoryById($id);

        $category->delete();

        Log::info('CategoryService: Category deleted successfully', [
            'categoryId' => $id,
            'data' => $category->toArray(),
        ]);
    }

    public function getRouteInCategory(string $categoryId): array
    {
        Log::info('CategoryService: Getting route in category', [
            'categoryId' => $categoryId,
        ]);

        $category = $this->getCategoryById($categoryId);

        $routeProfiles = $category->routeProfiles()
            ->with(['checkpoints' => function ($query) {
                $query->orderBy('km_location', 'asc');
            }])
            ->get();

        Log::info('CategoryService: Route in category retrieved successfully', [
            'categoryId' => $categoryId,
        ]);

        return $routeProfiles->toArray();
    }

    public function getCategoryType(): Collection
    {

        Log::info('CategoryService: Getting category types');

        $categoryTypes = CategoryType::query()
            ->select(['id', 'name', 'color', 'distance_km', 'created_at', 'updated_at'])
            ->orderBy('distance_km')
            ->orderBy('name')
            ->get();

        Log::info('CategoryService: Category types retrieved successfully', [
            'count' => $categoryTypes->count(),
        ]);

        return $categoryTypes;
    }

    public function createCategoryType(array $data): CategoryType
    {
        Log::info('CategoryService: Creating category type', [
            'data' => $data,
        ]);

        $categoryType = CategoryType::create($data);

        Log::info('CategoryService: Category type created successfully', [
            'categoryTypeId' => $categoryType->id,
        ]);

        return $categoryType;
    }

    private function getCategoryTypeById(string $id): CategoryType
    {
        $categoryType = CategoryType::find($id);

        if (! $categoryType) {
            Log::warning('CategoryService: Category type not found', [
                'categoryTypeId' => $id,
            ]);
            throw new HttpResponseException(response()->json([
                'message' => 'Tipe kategori tidak ditemukan',
            ], 404));
        }

        return $categoryType;
    }

    public function updateCategoryType(string $id, array $data): CategoryType
    {
        Log::info('CategoryService: Updating category type', [
            'categoryTypeId' => $id,
            'data' => $data,
        ]);

        $categoryType = $this->getCategoryTypeById($id);

        $categoryType->update($data);

        Log::info('CategoryService: Category type updated successfully', [
            'categoryTypeId' => $id,
        ]);

        return $categoryType;
    }

    public function deleteCategoryType(string $id): void
    {
        Log::info('CategoryService: Deleting category type', [
            'categoryTypeId' => $id,
        ]);

        $categoryType = $this->getCategoryTypeById($id);

        $categoryType->delete();

        Log::info('CategoryService: Category type deleted successfully', [
            'categoryTypeId' => $id,
        ]);
    }
}
