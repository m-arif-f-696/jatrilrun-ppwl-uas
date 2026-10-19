<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_no_token_is_provided(): void
    {
        $response = $this->post('/api/media/upload');

        $response->assertUnauthorized();
    }

    public function test_valid_authenticated_upload_is_stored_and_returns_201(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('route-banner.jpg');

        $response = $this->actingAs($user, 'sanctum')
            ->post('/api/media/upload', [
                'file' => $file,
                'type' => 'banner',
            ]);

        $response->assertCreated()
            ->assertJson([
                'status' => 'success',
                'message' => 'File berhasil diunggah sementara',
            ])
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'filename',
                    'relative_path',
                    'url',
                ],
            ]);

        $relativePath = $response->json('data.relative_path');

        $this->assertStringStartsWith('temp/banner/', $relativePath);
        Storage::disk('public')->assertExists($relativePath);
    }

    public function test_returns_422_when_file_is_missing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->post('/api/media/upload');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'file' => 'File media wajib diunggah.',
            ]);
    }

    public function test_returns_422_when_file_format_is_invalid(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('document.pdf', 10, 'application/pdf');

        $response = $this->actingAs($user, 'sanctum')
            ->post('/api/media/upload', [
                'file' => $file,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'file' => 'Format file harus berupa gambar (jpeg, png, jpg, gif, webp) atau file GPX (gpx, xml).',
            ]);
    }
}
