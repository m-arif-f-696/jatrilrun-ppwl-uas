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

    public function test_gpx_and_xml_uploads_are_always_stored_as_gpx_with_random_name(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        foreach (['route.xml', 'route.gpx', 'evil.xhtml.xml'] as $name) {
            $file = UploadedFile::fake()->createWithContent($name, '<?xml version="1.0"?><gpx></gpx>');

            $path = $this->actingAs($user, 'sanctum')
                ->post('/api/media/upload', ['file' => $file, 'type' => 'gpx'])
                ->assertCreated()
                ->json('data.relative_path');

            $this->assertMatchesRegularExpression('#^temp/gpx/[0-9a-f-]{36}\.gpx$#', $path);
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_image_upload_ignores_client_extension_and_uses_random_name(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('proof.jpg');

        $path = $this->actingAs($user, 'sanctum')
            ->post('/api/media/upload', ['file' => $file, 'type' => 'photo'])
            ->assertCreated()
            ->json('data.relative_path');

        $this->assertMatchesRegularExpression('#^temp/photo/[0-9a-f-]{36}\.jpg$#', $path);
    }

    public function test_clean_temp_uploads_deletes_only_old_temp_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('temp/photo/old.jpg', 'x');
        Storage::disk('public')->put('temp/photo/new.jpg', 'x');
        Storage::disk('public')->put('events/banner/permanent.jpg', 'x');
        touch(Storage::disk('public')->path('temp/photo/old.jpg'), now()->subHours(30)->getTimestamp());

        $this->artisan('app:clean-temp-uploads')->assertSuccessful();

        Storage::disk('public')->assertMissing('temp/photo/old.jpg');
        Storage::disk('public')->assertExists('temp/photo/new.jpg');
        Storage::disk('public')->assertExists('events/banner/permanent.jpg');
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
