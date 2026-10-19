<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Requests\UploadMediaRequest;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class MediaUploadController extends Controller implements HasMiddleware
{
    public function __construct(
        protected FileUploadService $uploadService
    ) {}

    public static function middleware(): array
    {
        return [new Middleware(ErrorHandlerMiddleware::class)];
    }

    public function storeTemp(UploadMediaRequest $request): JsonResponse
    {
        // Data file dijamin sudah lolos validasi dari UploadMediaRequest
        $file = $request->file('file');
        $folderType = $request->input('type', 'photos');

        // Serahkan eksekusi penyimpanan sementara ke Service Layer
        $uploadResult = $this->uploadService->uploadTemporary($file, 'temp/'.$folderType);

        return response()->json([
            'status' => 'success',
            'message' => 'File berhasil diunggah sementara',
            'data' => $uploadResult,
        ], 201);
    }
}
