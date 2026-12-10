<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;

class RestoreKostRoomTypes
{
    /**
     * Kembalikan setiap tipe kamar kost ke status sebelum beku lalu kosongkan
     * penandanya. Baris tanpa status sebelumnya dibiarkan apa adanya.
     */
    public function handle(Kost $kost): void
    {
        RoomType::query()
            ->where('kost_id', $kost->getKey())
            ->whereNotNull('status_before_freeze')
            ->update([
                'status' => DB::raw('status_before_freeze'),
                'status_before_freeze' => null,
            ]);
    }
}
