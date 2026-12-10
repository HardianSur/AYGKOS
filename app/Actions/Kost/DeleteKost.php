<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use App\Models\KostFileCleanup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteKost
{
    public function __construct(private readonly CleanupKostFile $cleanupKostFile) {}

    /**
     * Permanently remove a kost and its dependent rows, then remove its files.
     * Storage failures are logged because the database deletion has committed.
     *
     * @return array{kost_id: string, cleanup_ids: list<string>}
     */
    public function handle(
        Kost $kost,
        bool $approvedDeletionRequest = false,
        bool $cleanupFiles = true,
    ): array {
        $photoPaths = [];
        $documentPaths = [];
        $cleanupIds = [];
        $kostId = (string) $kost->getKey();

        DB::transaction(function () use (
            $kost,
            $approvedDeletionRequest,
            $kostId,
            &$photoPaths,
            &$documentPaths,
            &$cleanupIds,
        ): void {
            $lockedKost = Kost::query()
                ->whereKey($kost->getKey())
                ->lockForUpdate()
                ->first();

            $canDeleteDirectly = $lockedKost instanceof Kost
                && in_array($lockedKost->status, ['menunggu_verifikasi', 'ditolak', 'nonaktif'], true)
                && $lockedKost->deletion_requested_at === null;
            $canDeleteApprovedRequest = $approvedDeletionRequest
                && $lockedKost instanceof Kost
                && in_array($lockedKost->status, ['disetujui', 'ditangguhkan'], true)
                && $lockedKost->deletion_requested_at === null;

            if (! $canDeleteDirectly && ! $canDeleteApprovedRequest) {
                throw ValidationException::withMessages([
                    'status' => 'Kost ini tidak dapat dihapus langsung.',
                ]);
            }

            $photoPaths = array_values(array_filter(
                $lockedKost->photos()->pluck('photo_path')->all(),
                static fn (mixed $path): bool => is_string($path),
            ));
            $documentPaths = array_values(array_filter(
                $lockedKost->documents()->pluck('file_path')->all(),
                static fn (mixed $path): bool => is_string($path),
            ));

            $cleanupIds = $this->storeCleanupEntries($kostId, $photoPaths, $documentPaths);
            $lockedKost->forceDelete();
        });

        $deletedFiles = [
            'kost_id' => $kostId,
            'cleanup_ids' => $cleanupIds,
        ];

        if ($cleanupFiles) {
            $this->cleanupFiles($deletedFiles);
        }

        return $deletedFiles;
    }

    /**
     * @param  array{kost_id: string, cleanup_ids: list<string>}  $deletedFiles
     */
    public function cleanupFiles(array $deletedFiles): void
    {
        foreach ($deletedFiles['cleanup_ids'] as $cleanupId) {
            try {
                $this->cleanupKostFile->handle($cleanupId);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    /**
     * @param  list<string>  $photoPaths
     * @param  list<string>  $documentPaths
     * @return list<string>
     */
    private function storeCleanupEntries(string $kostId, array $photoPaths, array $documentPaths): array
    {
        $files = [
            ...array_map(
                fn (string $path): array => ['disk' => 'public', 'path' => $path],
                $photoPaths,
            ),
            ...array_map(
                fn (string $path): array => ['disk' => 'local', 'path' => $path],
                $documentPaths,
            ),
        ];

        return array_map(
            fn (array $file): string => (string) KostFileCleanup::query()->create([
                'kost_id' => $kostId,
                'disk' => $file['disk'],
                'path' => $file['path'],
            ])->getKey(),
            $files,
        );
    }
}
