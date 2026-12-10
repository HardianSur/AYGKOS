<?php

namespace App\Actions\RoomType;

use App\Actions\RoomType\Concerns\GuardsRoomTypeFreeze;
use App\Actions\RoomType\Concerns\NormalizesRoomTypeData;
use App\Actions\StoreImage;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UpdateRoomType
{
    use GuardsRoomTypeFreeze, NormalizesRoomTypeData;

    public function __construct(private readonly StoreImage $storeImage) {}

    /**
     * Replace the room type data, pivot rows, and photos in one transaction.
     * Removed photo files are deleted after the database changes commit.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(RoomType $roomType, array $data): RoomType
    {
        $newPaths = [];
        $removedPaths = [];

        try {
            foreach ($this->photos($data) as $file) {
                $newPaths[] = $this->storeImage->scaled($file);
            }

            DB::transaction(function () use ($roomType, $data, $newPaths, &$removedPaths): void {
                $this->ensureKostNotFrozen($roomType->kost_id);

                $roomType->update([
                    'name' => $data['name'],
                    'price_per_month' => (int) $data['price_per_month'],
                    'total_rooms' => (int) $data['total_rooms'],
                    'available_rooms' => (int) $data['available_rooms'],
                    'notes' => $data['notes'] ?? null,
                ]);

                $roomType->facilities()->sync($this->ids($data, 'facilities'));
                $roomType->rules()->sync($this->ids($data, 'rules'));

                $specifications = [];

                foreach ($this->specifications($data) as $id => $value) {
                    $specifications[$id] = ['value' => $value];
                }

                $roomType->specifications()->sync($specifications);

                $removeIds = $this->ids($data, 'remove_photos');

                if ($removeIds !== []) {
                    $removedPaths = $roomType->photos()
                        ->whereKey($removeIds)
                        ->pluck('photo_path')
                        ->all();

                    $roomType->photos()->whereKey($removeIds)->delete();
                }

                $categories = $this->categories($data);
                $nextOrder = (int) $roomType->photos()->max('sort_order') + 1;

                foreach ($newPaths as $offset => $path) {
                    $roomType->photos()->create([
                        'kost_id' => $roomType->kost_id,
                        'category' => $categories[$offset] ?? 'kamar',
                        'photo_path' => $path,
                        'sort_order' => $nextOrder + $offset,
                        'is_primary' => false,
                    ]);
                }

                $this->setPrimaryPhoto($roomType, $data);
            });

            if ($removedPaths !== []) {
                Storage::disk('public')->delete($removedPaths);
            }

            return $roomType;
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPaths);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function setPrimaryPhoto(RoomType $roomType, array $data): void
    {
        $photos = $roomType->photos()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($photos->isEmpty()) {
            return;
        }

        $requested = $data['primary_photo_id'] ?? null;
        $primary = is_string($requested)
            ? $photos->firstWhere('id', $requested)
            : null;

        $primary ??= $photos->first();

        $roomType->photos()->update(['is_primary' => false]);
        $roomType->photos()->whereKey($primary->id)->update(['is_primary' => true]);
    }
}
