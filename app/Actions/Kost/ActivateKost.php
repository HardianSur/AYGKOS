<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use Illuminate\Validation\ValidationException;

class ActivateKost
{
    /**
     * Change an inactive kost back to approved with a conditional update.
     */
    public function handle(Kost $kost): Kost
    {
        $updated = Kost::query()
            ->whereKey($kost->getKey())
            ->where('status', 'nonaktif')
            ->whereNull('deletion_requested_at')
            ->update(['status' => 'disetujui']);

        if ($updated === 0) {
            throw ValidationException::withMessages([
                'status' => 'Status kost sudah berubah. Muat ulang halaman lalu coba kembali.',
            ]);
        }

        return $kost->refresh();
    }
}
