<?php

namespace App\Actions\RoomType;

use App\Actions\RoomType\Concerns\GuardsRoomTypeFreeze;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;

class UpdateAvailableRooms
{
    use GuardsRoomTypeFreeze;

    /**
     * Change only the available room count of a room type.
     */
    public function handle(RoomType $roomType, int $availableRooms): RoomType
    {
        return DB::transaction(function () use ($roomType, $availableRooms): RoomType {
            $this->ensureKostNotFrozen($roomType->kost_id);

            $roomType->update(['available_rooms' => $availableRooms]);

            return $roomType;
        });
    }
}
