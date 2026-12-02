<?php

namespace App\Actions\Kost;

use App\Actions\Kost\Concerns\ReviewsKost;
use App\Models\Kost;
use App\Models\User;

class SuspendKost
{
    use ReviewsKost;

    /**
     * Suspend an approved kost with the reason it can no longer be public.
     */
    public function handle(Kost $kost, User $admin, string $reason): Kost
    {
        return $this->review(
            $kost,
            $admin,
            'disetujui',
            'ditangguhkan',
            $reason,
            'kost_ditangguhkan',
            "Kost \"{$kost->name}\" ditangguhkan. Alasan: {$reason}",
        );
    }
}
