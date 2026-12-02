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
    public function moveToPermanent(string $tempPath, string $targetFolder, string $targetDisk = 'public'): string
    {
        $this->assertTemporaryPath($tempPath);

        $tempDisk = Storage::disk('public');

        if (! $tempDisk->exists($tempPath)) {
            throw new HttpResponseException(response()->json([
                'message' => 'File temporary tidak ditemukan.',
            ], 422));
        }

        $filename = basename($tempPath);
        $newPath = $targetFolder.'/'.$filename;

        if ($targetDisk === 'public') {
            $tempDisk->move($tempPath, $newPath);

            return $newPath;
        }

        // Pindah antar disk (misal bucket publik -> bucket privat): salin lewat stream lalu hapus file temp.
        $stream = $tempDisk->readStream($tempPath);
        Storage::disk($targetDisk)->writeStream($newPath, $stream);

        if (is_resource($stream)) {
            fclose($stream);
        }

        $tempDisk->delete($tempPath);

        return $newPath;
    }

    public function deleteFile(string $filePath, string $disk = 'public'): void
    {
        if (Storage::disk($disk)->exists($filePath)) {
            Storage::disk($disk)->delete($filePath);
        }
    }

    /**
     * URL file publik (bucket publik di produksi, storage lokal saat development).
     */
    public function publicUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /**
     * URL sementara untuk file privat (bukti bayar/refund).
     */
    public function privateUrl(?string $path, int $minutes = 15): ?string
    {
        if (! $path) {
            return null;
        }

        return Storage::disk('private')->temporaryUrl($path, now()->addMinutes($minutes));
    }

    /**
     * Path file di filesystem lokal. Untuk disk remote (S3) file diunduh dulu ke file sementara
     * yang dihapus otomatis saat request selesai.
     */
    public function localPath(string $path, string $disk = 'public'): string
    {
        $storage = Storage::disk($disk);

        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            return $storage->path($path);
        }

        $localPath = tempnam(sys_get_temp_dir(), 'upl_');
        $source = $storage->readStream($path);
        file_put_contents($localPath, $source);

        if (is_resource($source)) {
            fclose($source);
        }

        register_shutdown_function(static fn () => @unlink($localPath));

        return $localPath;
    }
}
