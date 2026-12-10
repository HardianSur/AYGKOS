<?php

namespace App\Actions\Kost;

use App\Models\Kost;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectKostDeletion
{
    public function __construct(private readonly RestoreKostRoomTypes $restoreKostRoomTypes) {}

    /**
     * Clear a pending deletion request, restore its room types, record the
     * rejection, and notify the owner.
     */
    public function handle(Kost $kost, string $reason, string $requestId): Kost
    {
        return DB::transaction(function () use ($kost, $reason, $requestId): Kost {
            $updated = Kost::query()
                ->whereKey($kost->getKey())
                ->whereNotNull('deletion_requested_at')
                ->where('deletion_request_id', $requestId)
                ->update([
                    'deletion_requested_at' => null,
                    'deletion_request_id' => null,
                    'deletion_reason' => null,
                    'deletion_rejection_reason' => $reason,
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'deletion_requested_at' => 'Permintaan hapus sudah diputuskan atau tidak lagi menunggu.',
                ]);
            }

            $this->restoreKostRoomTypes->handle($kost);

            $kost->owner->notifications()->create([
                'type' => 'permintaan_hapus_ditolak',
                'message' => "Permintaan hapus kost \"{$kost->name}\" ditolak. Alasan: {$reason}",
                'reference_type' => 'kost',
                'reference_id' => $kost->getKey(),
            ]);

            return $kost->refresh();
        });
    }
}
