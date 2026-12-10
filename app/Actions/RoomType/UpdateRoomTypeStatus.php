<?php

namespace App\Actions\RoomType;

use App\Actions\RoomType\Concerns\GuardsRoomTypeFreeze;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateRoomTypeStatus
{
    use GuardsRoomTypeFreeze;

    /**
     * Change only the status of a room type.
     */
    public function handle(RoomType $roomType, string $status): RoomType
    {
        if (! in_array($status, ['aktif', 'nonaktif'], true)) {
            throw new InvalidArgumentException('Status tipe kamar tidak dikenal.');
        }

        return DB::transaction(function () use ($roomType, $status): RoomType {
            $this->ensureKostNotFrozen($roomType->kost_id);

            $roomType->update(['status' => $status]);

            return $roomType;
        });
    }
}
