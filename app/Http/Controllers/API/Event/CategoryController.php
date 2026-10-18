<?php

namespace App\Http\Controllers\API\Event;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\CategoryStoreRequest;
use App\Http\Requests\Event\CategoryTypeStoreRequest;
use App\Http\Requests\Event\CategoryTypeUpdateRequest;
use App\Http\Requests\Event\CategoryUpdateRequest;
use App\Http\Requests\Event\UpdateRouteRequest;
use App\Http\Requests\SuperAdminRequest;
use App\Http\Resources\Event\CategoryResource;
use App\Http\Resources\Event\CategoryTypeCollection;
use App\Http\Resources\Event\CategoryTypeResource;
use App\Services\Event\CategoryService;
use App\Services\Event\RouteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService,
        protected RouteService $routeService
    ) {}

    public function show(string $id): JsonResponse
    {
        Log::info('CategoryController: Get category', ['category_id' => $id]);

        $category = $this->categoryService->getCategoriesById($id, request()->user());

        return (new CategoryResource($category))->additional([
            'message' => 'Detail kategori berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function store(CategoryStoreRequest $request): JsonResponse
    {
        Log::info('CategoryController: Create category', [
            'event_id' => $request->validated('event_id'),
            'admin_id' => $request->user()?->id,
        ]);

        $data = $request->validated();
        $eventId = $data['event_id'];
        unset($data['event_id']);

        $category = $this->categoryService->createCategories([$data], $eventId)[0];

        return (new CategoryResource($category->load('categoryType')))->additional([
            'message' => 'Kategori berhasil dibuat',
        ])->response()->setStatusCode(201);
    }

    public function route(string $id): JsonResponse
    {
        Log::info('CategoryController: Get category route', ['category_id' => $id]);

        return response()->json([
            'message' => 'Route kategori berhasil diambil',
            'data' => $this->categoryService->getRouteInCategory($id),
        ]);
    }

    public function update(CategoryUpdateRequest $request, string $id): JsonResponse
    {
        Log::info('CategoryController: Update category', [
            'category_id' => $id,
            'admin_id' => $request->user()?->id,
        ]);

        $category = $this->categoryService->updateCategory($id, $request->validated());

        return (new CategoryResource($category->load('categoryType')))->additional([
            'message' => 'Kategori berhasil diupdate',
        ])->response()->setStatusCode(200);
    }

    public function destroy(CategoryUpdateRequest $request, string $id): JsonResponse
    {
        Log::info('CategoryController: Delete category', [
            'category_id' => $id,
            'admin_id' => $request->user()?->id,
        ]);

        $this->categoryService->deleteCategory($id);

        return response()->json([
            'message' => 'Kategori berhasil dihapus',
        ]);
    }

    public function updateRoute(UpdateRouteRequest $request, string $id): JsonResponse
    {
        Log::info('CategoryController: Update category route', [
            'category_id' => $id,
            'admin_id' => $request->user()?->id,
        ]);

        $route = $this->routeService->updateRoute($id, $request->validated());

        return response()->json([
            'message' => 'Route berhasil diupdate',
            'data' => $route,
        ]);
    }

    public function indexType(): JsonResponse
    {
        Log::info('CategoryController: Get category types');

        return (new CategoryTypeCollection($this->categoryService->getCategoryType()))
            ->additional([
                'message' => 'List tipe kategori berhasil diambil',
            ])
            ->response()
            ->setStatusCode(200);
    }

    public function storeType(CategoryTypeStoreRequest $request): JsonResponse
    {
        Log::info('CategoryController: Create category type', [
            'admin_id' => $request->user()->id,
        ]);

        $categoryType = $this->categoryService->createCategoryType($request->validated());

        return (new CategoryTypeResource($categoryType))->additional([
            'message' => 'Tipe kategori berhasil dibuat',
        ])->response()->setStatusCode(201);
    }

    public function updateType(CategoryTypeUpdateRequest $request, string $id): JsonResponse
    {
        Log::info('CategoryController: Update category type', [
            'category_type_id' => $id,
            'admin_id' => $request->user()->id,
        ]);

        $categoryType = $this->categoryService->updateCategoryType($id, $request->validated());

        return (new CategoryTypeResource($categoryType))->additional([
            'message' => 'Tipe kategori berhasil diupdate',
        ])->response()->setStatusCode(200);
    }

    public function destroyType(SuperAdminRequest $request, string $id): JsonResponse
    {
        Log::info('CategoryController: Delete category type', [
            'category_type_id' => $id,
            'admin_id' => $request->user()->id,
        ]);

        $this->categoryService->deleteCategoryType($id);

        return response()->json([
            'message' => 'Tipe kategori berhasil dihapus',
        ]);
    }
}
