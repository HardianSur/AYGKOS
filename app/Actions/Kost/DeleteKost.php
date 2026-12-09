<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class DeleteKost
{
    /**
     * Permanently remove a kost and its dependent rows, then remove its files.
     * Storage failures are logged because the database deletion has committed.
     */
    public function handle(Kost $kost, bool $approvedDeletionRequest = false): void
    {
        $photoPaths = [];
        $documentPaths = [];
        $kostId = (string) $kost->getKey();

        DB::transaction(function () use ($kost, $approvedDeletionRequest, &$photoPaths, &$documentPaths): void {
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

            $lockedKost->forceDelete();
        });

        $this->deleteFiles('public', $photoPaths, $kostId);
        $this->deleteFiles('local', $documentPaths, $kostId);
    }

    /**
     * @param  list<string>  $paths
     */
    private function deleteFiles(string $disk, array $paths, string $kostId): void
    {
        foreach ($paths as $path) {
            try {
                if (! Storage::disk($disk)->delete($path)) {
                    Log::warning('Berkas kost tidak berhasil dihapus setelah data dihapus.', [
                        'kost_id' => $kostId,
                        'disk' => $disk,
                        'path' => $path,
                    ]);
                }
            } catch (Throwable $exception) {
                Log::warning('Berkas kost gagal dihapus setelah data dihapus.', [
                    'kost_id' => $kostId,
                    'disk' => $disk,
                    'path' => $path,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }
    }
}
