<?php

namespace Tests\Feature;

use App\Services\FileUploadService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileStorageDisksTest extends TestCase
{
    public function test_payment_proof_is_moved_from_public_temp_to_private_disk(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        Storage::disk('public')->put('temp/proof.jpg', 'isi-bukti');

        $path = app(FileUploadService::class)->moveToPermanent('temp/proof.jpg', 'payment-proofs', 'private');

        $this->assertSame('payment-proofs/proof.jpg', $path);
        Storage::disk('private')->assertExists($path);
        Storage::disk('public')->assertMissing('temp/proof.jpg');
        Storage::disk('public')->assertMissing($path);
    }

    public function test_delete_file_only_touches_the_requested_disk(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        Storage::disk('private')->put('payment-proofs/a.jpg', 'x');
        Storage::disk('public')->put('payment-proofs/a.jpg', 'y');

        app(FileUploadService::class)->deleteFile('payment-proofs/a.jpg', 'private');

        Storage::disk('private')->assertMissing('payment-proofs/a.jpg');
        Storage::disk('public')->assertExists('payment-proofs/a.jpg');
    }

    public function test_private_url_is_null_without_a_path(): void
    {
        $this->assertNull(app(FileUploadService::class)->privateUrl(null));
    }
}
