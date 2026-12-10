<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use Illuminate\Validation\ValidationException;

class CancelKostDeletion
{
    /**
     * Cancel the pending deletion request for a kost.
     */
    public function handle(Kost $kost): Kost
    {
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

        return $kost->refresh();
    }
}
