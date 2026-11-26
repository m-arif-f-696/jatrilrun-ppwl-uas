<?php

namespace App\Console\Commands;

use App\Services\FileUploadService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:clean-temp-uploads {--hours=24 : Hapus file temp yang lebih lama dari jumlah jam ini}')]
#[Description('Delete abandoned files in the temp upload folder')]
class CleanTemporaryUploads extends Command
{
    public function __construct(private FileUploadService $fileUploadService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $deleted = $this->fileUploadService->cleanTemporaryFiles(max(1, (int) $this->option('hours')));
        $this->info("Deleted {$deleted} temporary file(s).");

        return self::SUCCESS;
    }
}
