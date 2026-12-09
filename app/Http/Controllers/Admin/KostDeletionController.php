<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Kost\DeleteKost;
use App\Actions\Kost\RejectKostDeletion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectKostDeletionRequest;
use App\Models\Kost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class KostDeletionController extends Controller
{
    public function approve(Kost $kost, DeleteKost $deleteKost): RedirectResponse
    {
        Gate::authorize('reviewDeletion', Kost::class);

        $requestedAt = $kost->deletion_requested_at;
        $reason = $kost->deletion_reason;
        $kostName = $kost->name;

        $claimed = Kost::query()
            ->whereKey($kost->getKey())
            ->whereNotNull('deletion_requested_at')
            ->update([
                'deletion_requested_at' => null,
                'deletion_reason' => null,
            ]);

        if ($claimed === 0) {
            throw ValidationException::withMessages([
                'deletion_requested_at' => 'Permintaan hapus sudah diputuskan atau tidak lagi menunggu.',
            ]);
        }

        $owner = $kost->owner;
        $kost->refresh();

        try {
            $deleteKost->handle($kost, approvedDeletionRequest: true);
        } catch (Throwable $exception) {
            Kost::query()
                ->whereKey($kost->getKey())
                ->whereNull('deletion_requested_at')
                ->update([
                    'deletion_requested_at' => $requestedAt,
                    'deletion_reason' => $reason,
                ]);

            throw $exception;
        }

        $owner->notifications()->create([
            'type' => 'kost_dihapus',
            'message' => "Kost \"{$kostName}\" dihapus setelah permintaan hapus disetujui Admin.",
            'reference_type' => 'kost',
            'reference_id' => $kost->getKey(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Permintaan hapus disetujui dan kost dihapus.',
        ]);

        return to_route('admin.kosts.index');
    }

    public function reject(
        RejectKostDeletionRequest $request,
        Kost $kost,
        RejectKostDeletion $rejectKostDeletion,
    ): RedirectResponse {
        Gate::authorize('reviewDeletion', Kost::class);

        $rejectKostDeletion->handle($kost, $request->string('reason')->toString());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Permintaan hapus ditolak dan alasan dicatat.',
        ]);

        return to_route('admin.kosts.show', $kost);
    }
}
