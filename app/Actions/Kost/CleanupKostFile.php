<?php

namespace App\Actions\Kost;

use App\Models\KostFileCleanup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CleanupKostFile
{
    /**
     * Delete one outbox entry's file. Missing files are already clean.
     */
    public function handle(KostFileCleanup|string $cleanup): bool
    {
        $cleanupId = $cleanup instanceof KostFileCleanup
            ? $cleanup->getKey()
            : $cleanup;

        try {
            return DB::transaction(function () use ($cleanupId): bool {
                $entry = KostFileCleanup::query()
                    ->whereKey($cleanupId)
                    ->lockForUpdate()
                    ->first();

                if (! $entry instanceof KostFileCleanup || $entry->cleaned_at !== null) {
                    return true;
                }

                $storage = Storage::disk($entry->disk);

                if ($storage->exists($entry->path) && ! $storage->delete($entry->path)) {
                    throw new RuntimeException('The file could not be deleted.');
                }

                $entry->update([
                    'cleaned_at' => now(),
                    'last_error' => null,
                    'next_attempt_at' => null,
                ]);

                return true;
            });
        } catch (Throwable $exception) {
            $entry = KostFileCleanup::query()->find($cleanupId);

            if ($entry instanceof KostFileCleanup && $entry->cleaned_at === null) {
                $attempts = $entry->attempts + 1;
                $delaySeconds = min(3600, 60 * (2 ** min($attempts - 1, 6)));

                $entry->update([
                    'attempts' => $attempts,
                    'next_attempt_at' => now()->addSeconds($delaySeconds),
                    'last_error' => $exception->getMessage(),
                ]);

                Log::warning('Berkas kost akan dicoba dihapus kembali.', [
                    'cleanup_id' => $entry->getKey(),
                    'kost_id' => $entry->kost_id,
                    'disk' => $entry->disk,
                    'path' => $entry->path,
                    'attempts' => $attempts,
                    'exception' => $exception->getMessage(),
                ]);
            }

            return false;
        }
    }
}
