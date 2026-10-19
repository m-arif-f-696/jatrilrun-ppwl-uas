<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FileUploadService
{
    /**
     * Upload file sementara (Pre-upload Pattern)
     */
    public function uploadTemporary(UploadedFile $file, string $folder = 'temp'): array
    {
        // 1. Generate nama unik agar tidak bentrok
        $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();

        // 2. Simpan ke disk (misal: storage/app/public/temp)
        $path = $file->storeAs($folder, $filename, 'public');

        return [
            'filename' => $filename,
            'relative_path' => $path,
            'url' => Storage::disk('public')->url($path),
        ];
    }

    /**
     * Pindahkan file dari folder temp ke folder permanen saat form diproses
     */
    public function moveToPermanent(string $tempPath, string $targetFolder): string
    {
        if (! Storage::disk('public')->exists($tempPath)) {
            throw new \InvalidArgumentException('File temporary tidak ditemukan.');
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
