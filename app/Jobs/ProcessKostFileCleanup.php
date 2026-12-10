<?php

namespace App\Jobs;

use App\Actions\Kost\CleanupKostFile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessKostFileCleanup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly string $cleanupId) {}

    public function handle(CleanupKostFile $cleanupKostFile): void
    {
        $cleanupKostFile->handle($this->cleanupId);
    }
}
