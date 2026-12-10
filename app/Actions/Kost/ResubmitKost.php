<?php

namespace App\Actions\Kost;

use App\Actions\Notification\NotifyAdmins;
use App\Models\Kost;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResubmitKost
{
    public function __construct(private readonly NotifyAdmins $notifyAdmins) {}

    /**
     * Return a rejected kost to the verification queue and notify active admins.
     */
    public function handle(Kost $kost): Kost
    {
        return DB::transaction(function () use ($kost): Kost {
            $updated = Kost::query()
                ->whereKey($kost->getKey())
                ->where('status', 'ditolak')
                ->whereNull('deletion_requested_at')
                ->update([
                    'status' => 'menunggu_verifikasi',
                    'status_reason' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'status' => 'Kost tidak dapat diajukan ulang karena statusnya sudah berubah.',
                ]);
            }

            $this->notifyAdmins->handle(
                'pengajuan_kost',
                "Kost \"{$kost->name}\" diajukan ulang dan menunggu verifikasi.",
                'kost',
                (string) $kost->getKey(),
            );

            return $kost->refresh();
        });
    }
}
