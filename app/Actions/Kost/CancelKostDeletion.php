<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelKostDeletion
{
    public function __construct(private readonly RestoreKostRoomTypes $restoreKostRoomTypes) {}

    /**
     * Cancel the pending deletion request for a kost and restore its room types.
     */
    public function handle(Kost $kost): Kost
    {
        return DB::transaction(function () use ($kost): Kost {
            $updated = Kost::query()
                ->whereKey($kost->getKey())
                ->whereNotNull('deletion_requested_at')
                ->update([
                    'deletion_requested_at' => null,
                    'deletion_request_id' => null,
                    'deletion_reason' => null,
                    'deletion_rejection_reason' => null,
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'deletion_requested_at' => 'Tidak ada permintaan hapus yang menunggu untuk dibatalkan.',
                ]);
            }

            $this->restoreKostRoomTypes->handle($kost);

            return $kost->refresh();
        });
    }
}
