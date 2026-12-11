<?php

namespace App\Http\Controllers;

use App\Actions\Complaint\SubmitComplaint;
use App\Http\Requests\Complaint\StoreComplaintRequest;
use App\Models\Complaint;
use App\Models\Kost;
use App\Models\RoomType;
use App\Models\User;
use App\Support\PrivateFileUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ComplaintController extends Controller
{
    private const PER_PAGE = 10;

    private const SEARCH_LIMIT = 10;

    /**
     * Show the signed-in user's own complaint history.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Complaint::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $complaints = $user->complaints()
            ->with(['kost:id,name,city', 'attachments'])
            ->latest()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Complaint $complaint): array => $this->row($complaint));

        return Inertia::render($this->page($user, 'index'), [
            'complaints' => $complaints,
        ]);
    }

    /**
     * Show the complaint submission form.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Complaint::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return Inertia::render($this->page($user, 'create'), [
            'categories' => $this->categoryOptions(),
            'locked' => $this->lockedContext($request),
        ]);
    }

    /**
     * Store a complaint submitted by the signed-in user.
     */
    public function store(
        StoreComplaintRequest $request,
        SubmitComplaint $submitComplaint,
    ): RedirectResponse {
        Gate::authorize('create', Complaint::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $complaint = $submitComplaint->handle($user, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Aduan berhasil dikirim dan akan ditinjau Admin.',
        ]);

        return to_route('complaints.show', $complaint);
    }

    /**
     * Search the catalog for the kost picker, at most ten rows.
     */
    public function kosts(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Complaint::class);

        $query = trim($request->string('q')->toString());

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $kosts = Kost::query()
            ->tampilKatalog()
            ->where(fn ($builder) => $builder
                ->where('name', 'ilike', "%{$query}%")
                ->orWhere('city', 'ilike', "%{$query}%"))
            ->orderBy('name')
            ->limit(self::SEARCH_LIMIT)
            ->get(['id', 'name', 'city'])
            ->map(fn (Kost $kost): array => [
                'id' => $kost->id,
                'name' => $kost->name,
                'city' => $kost->city,
            ])
            ->values();

        return response()->json($kosts);
    }

    /**
     * Show one complaint owned by the signed-in user.
     */
    public function show(Request $request, Complaint $complaint): Response
    {
        Gate::authorize('view', $complaint);

        $complaint->load(['kost:id,name,city', 'roomType:id,name', 'attachments']);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return Inertia::render($this->page($user, 'show'), [
            'complaint' => $this->detail($complaint),
        ]);
    }

    /**
     * Pick the page directory for the signed-in user's role.
     */
    private function page(?User $user, string $view): string
    {
        return $user?->isPemilikKost() === true
            ? "owner/complaints/{$view}"
            : "customer/complaints/{$view}";
    }

    /**
     * Pilihan kost dan tipe kamar yang dikunci dari halaman detail tipe kamar.
     *
     * Keduanya harus lolos scope katalog dan detail publik; bila salah satu
     * tidak valid, formulir kembali ke mode umum tanpa pilihan terkunci.
     *
     * @return array{kost: array{id: string, name: string, city: string}, room: array{id: string, name: string}}|null
     */
    private function lockedContext(Request $request): ?array
    {
        $kostId = $request->string('kost')->toString();
        $roomId = $request->string('room')->toString();

        if (! Str::isUuid($kostId) || ! Str::isUuid($roomId)) {
            return null;
        }

        $kost = Kost::query()
            ->tampilKatalog()
            ->whereKey($kostId)
            ->first(['id', 'name', 'city']);

        if (! $kost instanceof Kost) {
            return null;
        }

        $roomType = RoomType::query()
            ->tampilDetail()
            ->whereKey($roomId)
            ->where('kost_id', $kost->id)
            ->first(['id', 'name']);

        if (! $roomType instanceof RoomType) {
            return null;
        }

        return [
            'kost' => [
                'id' => $kost->id,
                'name' => $kost->name,
                'city' => $kost->city,
            ],
            'room' => [
                'id' => $roomType->id,
                'name' => $roomType->name,
            ],
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function categoryOptions(): array
    {
        $options = [];

        foreach (Complaint::CATEGORIES as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Complaint $complaint): array
    {
        return [
            'id' => $complaint->id,
            'category' => $complaint->category,
            'category_label' => Complaint::CATEGORIES[$complaint->category] ?? $complaint->category,
            'title' => $complaint->title,
            'status' => $complaint->status,
            'created_at' => $complaint->created_at?->format('Y-m-d H:i'),
            'responded_at' => $complaint->responded_at?->format('Y-m-d H:i'),
            'admin_response' => $complaint->admin_response,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Complaint $complaint): array
    {
        return [
            ...$this->row($complaint),
            'description' => $complaint->description,
            'kost' => $complaint->kost_id === null
                ? null
                : [
                    'id' => $complaint->kost->id,
                    'name' => $complaint->kost->name,
                    'city' => $complaint->kost->city,
                ],
            'room' => $complaint->room_type_id === null
                ? null
                : [
                    'id' => $complaint->roomType->id,
                    'name' => $complaint->roomType->name,
                ],
            'attachments' => $complaint->attachments
                ->map(fn ($attachment): array => [
                    'id' => $attachment->id,
                    'name' => $attachment->original_name ?? 'Lampiran',
                    'url' => PrivateFileUrl::for($attachment->file_path),
                ])
                ->values()
                ->all(),
        ];
    }
}
