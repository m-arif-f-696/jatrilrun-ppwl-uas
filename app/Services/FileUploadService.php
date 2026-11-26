<?php

namespace App\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    /**
     * Ekstensi gambar yang boleh disimpan (ditentukan dari isi file, bukan dari nama file client).
     *
     * @var list<string>
     */
    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'png', 'gif', 'webp'];

    /**
     * Upload file sementara (Pre-upload Pattern)
     */
    public function uploadTemporary(UploadedFile $file, string $folder = 'temp'): array
    {
        // 1. Nama acak yang tidak bisa ditebak; ekstensi ditentukan server, bukan client.
        $filename = Str::uuid()->toString().'.'.$this->resolveSafeExtension($file);

        // 2. Simpan ke disk (misal: storage/app/public/temp)
        $path = $file->storeAs($folder, $filename, 'public');

        return [
            'filename' => $filename,
            'relative_path' => $path,
            'url' => Storage::disk('public')->url($path),
        ];
    }

    /**
     * XML/GPX selalu disimpan sebagai .gpx (mencegah XML/XHTML disajikan sebagai halaman web);
     * gambar memakai ekstensi hasil deteksi isi file dan harus ada di whitelist.
     */
    private function resolveSafeExtension(UploadedFile $file): string
    {
        $clientExtension = strtolower($file->getClientOriginalExtension());

        if (in_array($clientExtension, ['gpx', 'xml'], true)) {
            return 'gpx';
        }

        $detected = strtolower((string) $file->extension());
        $detected = $detected === 'jpeg' ? 'jpg' : $detected;

        if (in_array($detected, ['gpx', 'xml'], true)) {
            return 'gpx';
        }

        if (! in_array($detected, self::ALLOWED_IMAGE_EXTENSIONS, true)) {
            throw new HttpResponseException(response()->json([
                'message' => 'Tipe file tidak didukung.',
            ], 422));
        }

        return $detected;
    }

    /**
     * Hapus file di folder temp/ yang lebih lama dari batas jam. Mengembalikan jumlah file terhapus.
     */
    public function cleanTemporaryFiles(int $olderThanHours = 24): int
    {
        $disk = Storage::disk('public');
        $threshold = now()->subHours($olderThanHours)->getTimestamp();
        $deleted = 0;

        foreach ($disk->allFiles('temp') as $path) {
            if ($disk->lastModified($path) < $threshold) {
                $disk->delete($path);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Pastikan path berada di folder temp/ dan tidak mengandung traversal.
     */
    public function assertTemporaryPath(string $path): void
    {
        $segments = explode('/', str_replace('\\', '/', $path));

        if (! str_starts_with($path, 'temp/')
            || str_contains($path, "\0")
            || array_intersect($segments, ['..', '.', '']) !== []) {
            throw new HttpResponseException(response()->json([
                'message' => 'Path file sementara tidak valid.',
            ], 422));
        }
    }

    /**
     * Pindahkan file dari folder temp ke folder permanen saat form diproses
     */
    public function moveToPermanent(string $tempPath, string $targetFolder): string
    {
        $this->assertTemporaryPath($tempPath);

        if (! Storage::disk('public')->exists($tempPath)) {
            throw new HttpResponseException(response()->json([
                'message' => 'File temporary tidak ditemukan.',
            ], 422));
        }

        $filename = basename($tempPath);
        $newPath = $targetFolder.'/'.$filename;

        // Move/Rename file
        Storage::disk('public')->move($tempPath, $newPath);

        return $newPath;
    }

    public function deleteFile(string $filePath): void
    {
        if (Storage::disk('public')->exists($filePath)) {
            Storage::disk('public')->delete($filePath);
        }
    }
}
