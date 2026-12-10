<?php

namespace App\Console\Commands;

use App\Jobs\ProcessKostFileCleanup;
use App\Models\KostFileCleanup;
use Illuminate\Console\Command;

class DispatchKostFileCleanups extends Command
{
    protected $signature = 'kost:process-file-cleanups {--limit=100}';

    protected $description = 'Dispatch pending kost file cleanup jobs.';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));

        KostFileCleanup::query()
            ->whereNull('cleaned_at')
            ->where(function ($query): void {
                $query
                    ->whereNull('next_attempt_at')
                    ->orWhere('next_attempt_at', '<=', now());
            })
            ->orderBy('created_at')
            ->limit($limit)
            ->pluck('id')
            ->each(fn (string $cleanupId) => ProcessKostFileCleanup::dispatch($cleanupId));

        return self::SUCCESS;
    }
}
