<?php

namespace App\Actions\Kost;

use App\Actions\Kost\Concerns\ReviewsKost;
use App\Models\Kost;
use App\Models\User;

class ApproveKost
{
    use ReviewsKost;

    /**
     * Approve a submitted kost so it can appear to the public.
     */
    public function handle(Kost $kost, User $admin): Kost
    {
        return $this->review(
            $kost,
            $admin,
            'menunggu_verifikasi',
            'disetujui',
            null,
            'kost_disetujui',
            "Kost \"{$kost->name}\" disetujui dan sudah tampil kepada publik.",
        );
    }
}
