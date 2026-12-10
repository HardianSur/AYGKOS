<?php

namespace App\Actions\Kost;

use App\Actions\Notification\NotifyAdmins;
use App\Models\Kost;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RequestKostDeletion
{
    public function __construct(
        private readonly NotifyAdmins $notifyAdmins,
        private readonly FreezeKostRoomTypes $freezeKostRoomTypes,
    ) {}

    /**
     * Record a deletion request for an approved or suspended kost.
     */
    public function handle(Kost $kost, ?string $reason = null): Kost
    {
        $requestId = (string) Str::uuid();

        return DB::transaction(function () use ($kost, $reason, $requestId): Kost {
            $updated = Kost::query()
                ->whereKey($kost->getKey())
                ->whereIn('status', ['disetujui', 'ditangguhkan'])
                ->whereNull('deletion_requested_at')
                ->update([
                    'deletion_requested_at' => now(),
                    'deletion_request_id' => $requestId,
                    'deletion_reason' => $reason,
                    'deletion_rejection_reason' => null,
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'deletion_reason' => 'Permintaan hapus tidak dapat diajukan karena status kost sudah berubah atau permintaan masih menunggu.',
                ]);
            }

            $this->freezeKostRoomTypes->handle($kost);

            $message = $reason !== null && $reason !== ''
                ? "Permintaan hapus kost \"{$kost->name}\" diajukan. Alasan: {$reason}"
                : "Permintaan hapus kost \"{$kost->name}\" diajukan.";

            $this->notifyAdmins->handle(
                'permintaan_hapus_kost',
                $message,
                'kost',
                (string) $kost->getKey(),
            );

            return $kost->refresh();
        });
    }
}
