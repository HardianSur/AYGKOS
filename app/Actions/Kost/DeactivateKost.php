<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use Illuminate\Validation\ValidationException;

class DeactivateKost
{
    /**
     * Change an approved kost to inactive with a conditional database update.
     */
    public function handle(Kost $kost): Kost
    {
        $updated = Kost::query()
            ->whereKey($kost->getKey())
            ->where('status', 'disetujui')
            ->whereNull('deletion_requested_at')
            ->update(['status' => 'nonaktif']);

        if ($updated === 0) {
            throw ValidationException::withMessages([
                'status' => 'Status kost sudah berubah. Muat ulang halaman lalu coba kembali.',
            ]);
        }

        return $kost->refresh();
    }
}
