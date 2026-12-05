<?php

namespace App\Actions\Favorite;

use App\Models\Favorite;
use App\Models\RoomType;
use App\Models\User;

class AddFavorite
{
    /**
     * Simpan favorit satu kali. `firstOrCreate` membaca ulang baris yang sudah
     * ada saat unique `(user_id, room_type_id)` dilanggar oleh klik ganda.
     */
    public function handle(User $user, RoomType $roomType): Favorite
    {
        return $user->favorites()->firstOrCreate([
            'room_type_id' => $roomType->id,
        ]);
    }
}
