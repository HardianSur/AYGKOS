<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Kost\ApproveKost;
use App\Actions\Kost\RejectKost;
use App\Actions\Kost\SuspendKost;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectKostRequest;
use App\Http\Requests\Admin\SuspendKostRequest;
use App\Models\Kost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class KostReviewController extends Controller
{
    /**
     * Approve a submitted kost so it becomes visible to the public.
     */
    public function approve(Kost $kost, ApproveKost $action): RedirectResponse
    {
        Gate::authorize('reviewAsAdmin', Kost::class);

        $action->handle($kost, $this->admin());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kost disetujui dan sudah tampil kepada publik.',
        ]);

        return to_route('admin.kosts.show', $kost);
    }

    /**
     * Reject a submitted kost with a reason the owner can read.
     */
    public function reject(RejectKostRequest $request, Kost $kost, RejectKost $action): RedirectResponse
    {
        Gate::authorize('reviewAsAdmin', Kost::class);

        $action->handle($kost, $this->admin(), $request->string('reason')->toString());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kost ditolak dan alasannya tercatat.',
        ]);

        return to_route('admin.kosts.show', $kost);
    }

    /**
     * Suspend an approved kost with a reason the owner can read.
     */
    public function suspend(SuspendKostRequest $request, Kost $kost, SuspendKost $action): RedirectResponse
    {
        Gate::authorize('reviewAsAdmin', Kost::class);

        $action->handle($kost, $this->admin(), $request->string('reason')->toString());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kost ditangguhkan dan tidak lagi tampil kepada publik.',
        ]);

        return to_route('admin.kosts.show', $kost);
    }

    /**
     * The middleware and policy already admitted this request; the check here
     * narrows the type for the Action.
     */
    private function admin(): User
    {
        $user = request()->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
