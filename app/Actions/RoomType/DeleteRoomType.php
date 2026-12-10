<?php

namespace App\Actions\RoomType;

use App\Actions\RoomType\Concerns\GuardsRoomTypeFreeze;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteRoomType
{
    use GuardsRoomTypeFreeze;

    /**
     * Soft-delete a room type and remove its photo files from storage.
     * Photo rows are kept so the soft-deleted record stays intact.
     */
    public function handle(RoomType $roomType): RoomType
    {
        $paths = $roomType->photos()->pluck('photo_path')->all();

        DB::transaction(function () use ($roomType): void {
            $this->ensureKostNotFrozen($roomType->kost_id);

            $roomType->delete();
        });

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }

        return $roomType;
    }
}
