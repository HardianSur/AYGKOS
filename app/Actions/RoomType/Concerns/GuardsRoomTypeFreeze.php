<?php

namespace App\Actions\RoomType\Concerns;

use App\Models\Kost;
use Illuminate\Validation\ValidationException;

trait GuardsRoomTypeFreeze
{
    /**
     * Kunci baris kost dan tolak mutasi tipe kamar selama permintaan hapus
     * kost menunggu keputusan Admin.
     *
     * @throws ValidationException
     */
    protected function ensureKostNotFrozen(string $kostId): void
    {
        $kost = Kost::query()->whereKey($kostId)->lockForUpdate()->first();

        if (! $kost instanceof Kost || $kost->deletion_requested_at !== null) {
            throw ValidationException::withMessages([
                'room_type' => 'Tipe kamar tidak dapat diubah selama permintaan hapus kost menunggu keputusan Admin.',
            ]);
        }
    }
}
