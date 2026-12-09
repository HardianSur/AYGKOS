<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Kost\DeleteKost;
use App\Actions\Kost\RejectKostDeletion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectKostDeletionRequest;
use App\Models\Kost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class KostDeletionController extends Controller
{
    public function approve(Request $request, Kost $kost, DeleteKost $deleteKost): RedirectResponse
    {
        Gate::authorize('reviewDeletion', Kost::class);

        $validated = $request->validate([
            'deletion_request_id' => ['required', 'uuid'],
        ]);
        $requestId = $validated['deletion_request_id'];
        $kostName = $kost->name;
        $owner = $kost->owner;
        $deletedFiles = DB::transaction(function () use (
            $kost,
            $deleteKost,
            $requestId,
            $owner,
            $kostName,
        ): array {
            $claimed = Kost::query()
                ->whereKey($kost->getKey())
                ->whereNotNull('deletion_requested_at')
                ->where('deletion_request_id', $requestId)
                ->update([
                    'deletion_requested_at' => null,
                    'deletion_request_id' => null,
                    'deletion_reason' => null,
                ]);

            if ($claimed === 0) {
                throw ValidationException::withMessages([
                    'deletion_requested_at' => 'Permintaan hapus sudah diputuskan atau tidak lagi menunggu.',
                ]);
            }

            $deletedFiles = $deleteKost->handle(
                $kost,
                approvedDeletionRequest: true,
                cleanupFiles: false,
            );

            $owner->notifications()->create([
                'type' => 'kost_dihapus',
                'message' => "Kost \"{$kostName}\" dihapus setelah permintaan hapus disetujui Admin.",
                'reference_type' => 'kost',
                'reference_id' => $kost->getKey(),
            ]);

            return $deletedFiles;
        });

        $deleteKost->cleanupFiles($deletedFiles);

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

        $rejectKostDeletion->handle(
            $kost,
            $request->string('reason')->toString(),
            $request->string('deletion_request_id')->toString(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Permintaan hapus ditolak dan alasan dicatat.',
        ]);

        return to_route('admin.kosts.show', $kost);
    }
}
