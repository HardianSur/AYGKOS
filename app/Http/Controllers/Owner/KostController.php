<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Kost\ActivateKost;
use App\Actions\Kost\CancelKostDeletion;
use App\Actions\Kost\DeactivateKost;
use App\Actions\Kost\DeleteKost;
use App\Actions\Kost\RequestKostDeletion;
use App\Actions\Kost\ResubmitKost;
use App\Actions\Kost\SubmitKost;
use App\Actions\Kost\UpdateKost;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreKostRequest;
use App\Http\Requests\Owner\UpdateKostRequest;
use App\Models\Facility;
use App\Models\Kost;
use App\Models\Photo;
use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class KostController extends Controller
{
    /**
     * Show the kost list owned by the signed-in owner.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Kost::class);

        $statuses = ['menunggu_verifikasi', 'disetujui', 'ditolak', 'ditangguhkan', 'nonaktif'];
        $status = $request->query('status');

        $kosts = $request->user()
            ->kosts()
            ->when(
                is_string($status) && in_array($status, $statuses, true),
                fn ($query) => $query->where('status', $status),
            )
            ->with('photos')
            ->latest()
            ->paginate(12)
            ->through(fn (Kost $kost): array => [
                'id' => $kost->id,
                'name' => $kost->name,
                'city' => $kost->city,
                'type' => $kost->type,
                'status' => $kost->status,
                'status_reason' => $kost->status_reason,
                'deletion_requested' => $kost->deletion_requested_at !== null,
                'deletion_reason' => $kost->deletion_reason,
                'photo_url' => $this->primaryPhotoUrl($kost),
            ]);

        return Inertia::render('owner/kosts/index', [
            'kosts' => $kosts,
        ]);
    }

    /**
     * Show the kost submission form.
     */
    public function create(): Response
    {
        Gate::authorize('create', Kost::class);

        return Inertia::render('owner/kosts/create', [
            'facilities' => $this->generalFacilities(),
            'rules' => $this->kostRules(),
            'geoapifyKey' => config('services.geoapify.key'),
        ]);
    }

    /**
     * Store a new kost submission.
     */
    public function store(StoreKostRequest $request, SubmitKost $submitKost): RedirectResponse
    {
        Gate::authorize('create', Kost::class);

        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $submitKost->handle($user, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kost berhasil diajukan dan menunggu verifikasi.',
        ]);

        return to_route('owner.kosts.index');
    }

    /**
     * Show the editable fields of a kost owned by the signed-in owner.
     */
    public function edit(Kost $kost): Response
    {
        Gate::authorize('update', $kost);

        $kost->load(['facilities', 'kostRules']);

        $photos = $kost->photos()
            ->whereNull('room_type_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Photo $photo): array => [
                'id' => $photo->id,
                'url' => Storage::disk('public')->url($photo->photo_path),
                'is_primary' => $photo->is_primary,
            ])
            ->values()
            ->all();

        return Inertia::render('owner/kosts/edit', [
            'kost' => [
                'id' => $kost->id,
                'name' => $kost->name,
                'type' => $kost->type,
                'description' => $kost->description,
                'status' => $kost->status,
                'facilities' => $kost->facilities->pluck('id')->all(),
                'rules' => $kost->kostRules->pluck('id')->all(),
                'photos' => $photos,
                'documents' => $kost->documents()->orderBy('type')->pluck('type')->all(),
            ],
            'facilities' => $this->generalFacilities(),
            'rules' => $this->kostRules(),
        ]);
    }

    /**
     * Save the editable fields of a kost owned by the signed-in owner.
     */
    public function update(
        UpdateKostRequest $request,
        Kost $kost,
        UpdateKost $updateKost,
    ): RedirectResponse {
        Gate::authorize('update', $kost);

        $updateKost->handle($kost, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Perubahan kost disimpan.',
        ]);

        return to_route('owner.kosts.index');
    }

    /**
     * Permanently delete a kost that has not been approved or suspended.
     */
    public function destroy(Kost $kost, DeleteKost $deleteKost): RedirectResponse
    {
        Gate::authorize('delete', $kost);

        $deleteKost->handle($kost);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kost dihapus.',
        ]);

        return to_route('owner.kosts.index');
    }

    /**
     * Request admin approval before permanently deleting an approved kost.
     */
    public function requestDeletion(
        Request $request,
        Kost $kost,
        RequestKostDeletion $requestKostDeletion,
    ): RedirectResponse {
        Gate::authorize('requestDeletion', $kost);

        /** @var array{reason?: string|null} $data */
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $requestKostDeletion->handle($kost, $data['reason'] ?? null);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Permintaan hapus dikirim ke Admin.',
        ]);

        return to_route('owner.kosts.index');
    }

    /**
     * Cancel a pending deletion request.
     */
    public function cancelDeletion(Kost $kost, CancelKostDeletion $cancelKostDeletion): RedirectResponse
    {
        Gate::authorize('cancelDeletion', $kost);

        $cancelKostDeletion->handle($kost);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Permintaan hapus dibatalkan.',
        ]);

        return to_route('owner.kosts.index');
    }

    /**
     * Return a rejected kost to the admin verification queue.
     */
    public function resubmit(Kost $kost, ResubmitKost $resubmitKost): RedirectResponse
    {
        Gate::authorize('resubmit', $kost);

        $resubmitKost->handle($kost);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kost diajukan ulang dan menunggu verifikasi Admin.',
        ]);

        return to_route('owner.kosts.index');
    }

    /**
     * Activate or deactivate a kost through its allowed lifecycle transition.
     */
    public function changeStatus(
        Request $request,
        Kost $kost,
        ActivateKost $activateKost,
        DeactivateKost $deactivateKost,
    ): RedirectResponse {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:disetujui,nonaktif'],
        ]);

        $status = $data['status'];
        Gate::authorize($status === 'nonaktif' ? 'deactivate' : 'activate', $kost);

        if ($status === 'nonaktif') {
            $deactivateKost->handle($kost);
        } else {
            $activateKost->handle($kost);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === 'nonaktif' ? 'Kost dinonaktifkan.' : 'Kost diaktifkan kembali.',
        ]);

        return to_route('owner.kosts.index');
    }

    /**
     * Get the public URL of the kost's primary photo, when one exists.
     */
    private function primaryPhotoUrl(Kost $kost): ?string
    {
        $photo = $kost->photos->firstWhere('is_primary', true);

        if (! $photo instanceof Photo) {
            return null;
        }

        return Storage::disk('public')->url($photo->photo_path);
    }

    /**
     * @return array<int, array{id: string, name: string, icon: string}>
     */
    private function generalFacilities(): array
    {
        return Facility::query()
            ->where('scope', 'umum')
            ->orderBy('name')
            ->get()
            ->map(fn (Facility $facility): array => [
                'id' => $facility->id,
                'name' => $facility->name,
                'icon' => $facility->icon,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{id: string, name: string, icon: string}>
     */
    private function kostRules(): array
    {
        return Rule::query()
            ->where('scope', 'kost')
            ->orderBy('name')
            ->get()
            ->map(fn (Rule $rule): array => [
                'id' => $rule->id,
                'name' => $rule->name,
                'icon' => $rule->icon,
            ])
            ->values()
            ->all();
    }
}
