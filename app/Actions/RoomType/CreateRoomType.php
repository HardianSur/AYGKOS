<?php

namespace App\Actions\RoomType;

use App\Actions\RoomType\Concerns\GuardsRoomTypeFreeze;
use App\Actions\RoomType\Concerns\NormalizesRoomTypeData;
use App\Actions\StoreImage;
use App\Models\Kost;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreateRoomType
{
    use GuardsRoomTypeFreeze, NormalizesRoomTypeData;

    public function __construct(private readonly StoreImage $storeImage) {}

    /**
     * Store a new room type with its photos and master data in one transaction.
     * Files are written first and removed again if the transaction fails.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Kost $kost, array $data): RoomType
    {
        $paths = [];

        try {
            foreach ($this->photos($data) as $file) {
                $paths[] = $this->storeImage->scaled($file);
            }

            return DB::transaction(function () use ($kost, $data, $paths): RoomType {
                $this->ensureKostNotFrozen((string) $kost->getKey());

                $roomType = $kost->roomTypes()->create([
                    'name' => $data['name'],
                    'price_per_month' => (int) $data['price_per_month'],
                    'total_rooms' => (int) $data['total_rooms'],
                    'available_rooms' => (int) $data['available_rooms'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'nonaktif',
                ]);

                $roomType->facilities()->sync($this->ids($data, 'facilities'));
                $roomType->rules()->sync($this->ids($data, 'rules'));

                $specifications = [];

                foreach ($this->specifications($data) as $id => $value) {
                    $specifications[$id] = ['value' => $value];
                }

                $roomType->specifications()->sync($specifications);

                $categories = $this->categories($data);

                foreach ($paths as $index => $path) {
                    $roomType->photos()->create([
                        'kost_id' => $kost->id,
                        'category' => $categories[$index] ?? 'kamar',
                        'photo_path' => $path,
                        'sort_order' => $index,
                        'is_primary' => $index === 0,
                    ]);
                }

                return $roomType;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($paths);

            throw $exception;
        }
    }
}
