<?php

namespace App\Actions\Kost;

use App\Actions\Kost\Concerns\ReviewsKost;
use App\Models\Kost;
use App\Models\User;

class RejectKost
{
    use ReviewsKost;

    /**
     * Reject a submitted kost with the reason the owner needs to read.
     */
    public function handle(Kost $kost, User $admin, string $reason): Kost
    {
        return $this->review(
            $kost,
            $admin,
            'menunggu_verifikasi',
            'ditolak',
            $reason,
            'kost_ditolak',
            "Kost \"{$kost->name}\" ditolak. Alasan: {$reason}",
        );
    }
}
