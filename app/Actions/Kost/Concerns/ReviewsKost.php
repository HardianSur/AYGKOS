<?php

namespace App\Actions\Kost\Concerns;

use App\Models\Kost;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait ReviewsKost
{
    /**
     * Move a kost between review statuses and leave one notification for its
     * owner. The conditional update makes two admins deciding the same kost
     * race safely, and the notification is written in the same transaction.
     */
    private function review(
        Kost $kost,
        User $admin,
        string $from,
        string $to,
        ?string $reason,
        string $type,
        string $message,
    ): Kost {
        return DB::transaction(function () use ($kost, $admin, $from, $to, $reason, $type, $message): Kost {
            $updated = Kost::query()
                ->whereKey($kost->getKey())
                ->where('status', $from)
                ->update([
                    'status' => $to,
                    'status_reason' => $reason,
                    'reviewed_by' => $admin->getKey(),
                    'reviewed_at' => now(),
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'status' => 'Status kost sudah berubah. Muat ulang halaman lalu putuskan kembali.',
                ]);
            }

            $kost->owner->notifications()->create([
                'type' => $type,
                'message' => $message,
                'reference_type' => 'kost',
                'reference_id' => $kost->getKey(),
            ]);

            return $kost->refresh();
        });
    }
}
