<?php

namespace App\Actions\Kost;

use App\Actions\StoreImage;
use App\Models\Kost;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UpdateKost
{
    public function __construct(private readonly StoreImage $storeImage) {}

    /**
     * Update the editable kost fields, pivot rows, photos, and — only while
     * the kost is rejected — replacement documents. Photos and documents are
     * written first, rows change in a transaction, and replaced files are
     * deleted after the commit. A failed transaction removes the new files.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Kost $kost, array $data): Kost
    {
        $newPhotoPaths = [];
        $newDocumentPaths = [];
        $removedPhotoPaths = [];
        $removedDocumentPaths = [];

        try {
            foreach ($this->photos($data) as $file) {
                $newPhotoPaths[] = $this->storeImage->scaled($file);
            }

            if ($kost->status === 'ditolak') {
                foreach ($this->documents($data) as $type => $file) {
                    $path = $file->store('kost-documents', 'local');

                    if ($path === false) {
                        throw new RuntimeException('The document could not be stored.');
                    }

                    $newDocumentPaths[$type] = $path;
                }
            }

            DB::transaction(function () use (
                $kost,
                $data,
                $newPhotoPaths,
                $newDocumentPaths,
                &$removedPhotoPaths,
                &$removedDocumentPaths,
            ): void {
                $lockedKost = Kost::query()
                    ->whereKey($kost->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $lockedKost instanceof Kost || $lockedKost->deletion_requested_at !== null) {
                    throw ValidationException::withMessages([
                        'status' => 'Kost sedang menunggu keputusan permintaan hapus dan tidak dapat diubah.',
                    ]);
                }

                $kost = $lockedKost;

                if ($newDocumentPaths !== [] && $kost->status !== 'ditolak') {
                    throw ValidationException::withMessages([
                        'documents' => 'Dokumen izin hanya dapat diganti saat kost berstatus ditolak.',
                    ]);
                }

                $kost->update([
                    'name' => $data['name'],
                    'type' => $data['type'],
                    'description' => $data['description'] ?? null,
                ]);

                $kost->facilities()->sync($this->ids($data, 'facilities'));
                $kost->kostRules()->sync($this->ids($data, 'rules'));

                $removeIds = $this->ids($data, 'remove_photos');

                if ($removeIds !== []) {
                    $removedPhotoPaths = $kost->photos()
                        ->whereNull('room_type_id')
                        ->whereKey($removeIds)
                        ->pluck('photo_path')
                        ->all();

                    $kost->photos()
                        ->whereNull('room_type_id')
                        ->whereKey($removeIds)
                        ->delete();
                }

                if ($kost->photos()->whereNull('room_type_id')->count() + count($newPhotoPaths) > 10) {
                    throw ValidationException::withMessages([
                        'photos' => 'Maksimal 10 foto.',
                    ]);
                }

                $nextOrder = (int) $kost->photos()
                    ->whereNull('room_type_id')
                    ->max('sort_order') + 1;

                foreach ($newPhotoPaths as $offset => $path) {
                    $kost->photos()->create([
                        'category' => 'bangunan',
                        'photo_path' => $path,
                        'sort_order' => $nextOrder + $offset,
                        'is_primary' => false,
                    ]);
                }

                if (! $kost->photos()->whereNull('room_type_id')->exists()) {
                    throw ValidationException::withMessages([
                        'remove_photos' => 'Kost harus memiliki minimal satu foto.',
                    ]);
                }

                $this->setPrimaryPhoto($kost, $data);

                foreach ($newDocumentPaths as $type => $path) {
                    $removedDocumentPaths = [
                        ...$removedDocumentPaths,
                        ...$kost->documents()->where('type', $type)->pluck('file_path')->all(),
                    ];

                    $kost->documents()->where('type', $type)->delete();

                    $kost->documents()->create([
                        'type' => $type,
                        'file_path' => $path,
                    ]);
                }
            });

        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPhotoPaths);

            foreach ($newDocumentPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        if ($removedPhotoPaths !== []) {
            Storage::disk('public')->delete($removedPhotoPaths);
        }

        if ($removedDocumentPaths !== []) {
            Storage::disk('local')->delete($removedDocumentPaths);
        }

        return $kost->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function setPrimaryPhoto(Kost $kost, array $data): void
    {
        $photos = $kost->photos()
            ->whereNull('room_type_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $requested = $data['primary_photo_id'] ?? null;
        $primary = is_string($requested)
            ? $photos->firstWhere('id', $requested)
            : null;

        $primary ??= $photos->first();

        if ($primary === null) {
            return;
        }

        $kost->photos()->whereNull('room_type_id')->update(['is_primary' => false]);
        $kost->photos()->whereKey($primary->id)->update(['is_primary' => true]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<UploadedFile>
     */
    private function photos(array $data): array
    {
        $photos = $data['photos'] ?? [];

        if (! is_array($photos)) {
            return [];
        }

        $files = [];

        foreach ($photos as $photo) {
            if ($photo instanceof UploadedFile) {
                $files[] = $photo;
            }
        }

        return $files;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, UploadedFile>
     */
    private function documents(array $data): array
    {
        $documents = $data['documents'] ?? [];

        if (! is_array($documents)) {
            return [];
        }

        $files = [];

        foreach ($documents as $type => $document) {
            if (is_string($type) && $document instanceof UploadedFile) {
                $files[$type] = $document;
            }
        }

        return $files;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function ids(array $data, string $key): array
    {
        $values = $data[$key] ?? [];

        if (! is_array($values)) {
            return [];
        }

        $ids = [];

        foreach ($values as $value) {
            if (is_string($value) && $value !== '') {
                $ids[] = $value;
            }
        }

        return $ids;
    }
}
