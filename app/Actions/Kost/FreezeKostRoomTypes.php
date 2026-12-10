<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use App\Models\RoomType;
use Illuminate\Support\Facades\DB;

class FreezeKostRoomTypes
{
    /**
     * Bekukan seluruh tipe kamar kost yang belum dihapus dan simpan status
     * sebelumnya. Baris yang sudah ditangguhkan tidak ditimpa.
     */
    public function handle(Kost $kost): void
    {
        RoomType::query()
            ->where('kost_id', $kost->getKey())
            ->where('status', '!=', 'ditangguhkan')
            ->update([
                'status_before_freeze' => DB::raw('status'),
                'status' => 'ditangguhkan',
            ]);
    }
}
