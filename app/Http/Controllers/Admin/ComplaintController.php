<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Complaint\RespondToComplaint;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RespondComplaintRequest;
use App\Models\Complaint;
use App\Models\User;
use App\Support\PrivateFileUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ComplaintController extends Controller
{
    private const PER_PAGE = 10;

    /**
     * Show the complaint queue with status and category filters.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAnyAsAdmin', Complaint::class);

        $status = $this->filterValue($request, 'status');
        $category = $this->filterValue($request, 'category');
        $search = trim($request->string('q')->toString());
        $search = $search !== '' ? $search : null;
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search ?? '').'%';

        $complaints = Complaint::query()
            ->with(['user:id,name,email', 'kost:id,name'])
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when($category !== null, fn (Builder $query) => $query->where('category', $category))
            ->when($search !== null, fn (Builder $query) => $query->where(
                fn (Builder $inner) => $inner
                    ->whereLike('title', $pattern, caseSensitive: false)
                    ->orWhereLike('description', $pattern, caseSensitive: false)
                    ->orWhereHas(
                        'user',
                        fn (Builder $user) => $user
                            ->whereLike('name', $pattern, caseSensitive: false)
                            ->orWhereLike('email', $pattern, caseSensitive: false),
                    )
                    ->orWhereHas(
                        'kost',
                        fn (Builder $kost) => $kost->whereLike('name', $pattern, caseSensitive: false),
                    ),
            ))
            ->latest()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Complaint $complaint): array => $this->row($complaint));

        return Inertia::render('admin/complaints/index', [
            'complaints' => $complaints,
            'filters' => [
                'status' => $status,
                'category' => $category,
                'q' => $search,
            ],
        ]);
    }

    /**
     * Show one complaint with the complainant, attachments, and last response.
     */
    public function show(Complaint $complaint): Response
    {
        Gate::authorize('viewAsAdmin', Complaint::class);

        $complaint->load(['user:id,name,email', 'kost:id,name,city', 'roomType:id,name', 'attachments', 'handler:id,name']);

        return Inertia::render('admin/complaints/show', [
            'complaint' => [
                ...$this->row($complaint),
                'description' => $complaint->description,
                'complainant' => [
                    'name' => $complaint->user?->name,
                    'email' => $complaint->user?->email,
                ],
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
                'handler' => $complaint->handler?->name,
                'attachments' => $complaint->attachments
                    ->map(fn ($attachment): array => [
                        'id' => $attachment->id,
                        'name' => $attachment->original_name ?? 'Lampiran',
                        'url' => PrivateFileUrl::for($attachment->file_path),
                    ])
                    ->values()
                    ->all(),
            ],
            'statuses' => Complaint::STATUSES,
        ]);
    }

    /**
     * Save the Admin response and change the complaint status.
     */
    public function respond(
        RespondComplaintRequest $request,
        Complaint $complaint,
        RespondToComplaint $respondToComplaint,
    ): RedirectResponse {
        Gate::authorize('respondAsAdmin', Complaint::class);

        $admin = $request->user();

        if (! $admin instanceof User) {
            abort(401);
        }

        $respondToComplaint->handle($complaint, $admin, [
            'status' => $request->string('status')->toString(),
            'admin_response' => $request->string('admin_response')->toString(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tanggapan aduan tersimpan dan pengadu sudah diberi tahu.',
        ]);

        return back();
    }

    /**
     * Keep only a status or category value the schema accepts.
     */
    private function filterValue(Request $request, string $key): ?string
    {
        $value = $request->string($key)->toString();
        $allowed = $key === 'status'
            ? Complaint::STATUSES
            : array_keys(Complaint::CATEGORIES);

        return in_array($value, $allowed, true) ? $value : null;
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
            'complainant_name' => $complaint->user?->name,
            'complainant_email' => $complaint->user?->email,
            'kost_name' => $complaint->kost_id === null ? null : $complaint->kost->name,
            'admin_response' => $complaint->admin_response,
            'responded_at' => $complaint->responded_at?->format('Y-m-d H:i'),
            'created_at' => $complaint->created_at?->format('Y-m-d H:i'),
        ];
    }
}
