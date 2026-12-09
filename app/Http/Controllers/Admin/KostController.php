<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Support\PrivateFileUrl;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class KostController extends Controller
{
    /** @var list<string> */
    private const STATUSES = [
        'menunggu_verifikasi',
        'disetujui',
        'ditolak',
        'ditangguhkan',
        'nonaktif',
    ];

    /** @var list<string> */
    private const DOCUMENT_TYPES = [
        'domisili_usaha',
        'izin_lingkungan',
        'izin_kelurahan',
        'nib',
        'surat_pernyataan',
    ];

    /**
     * Show the verification list with status and submission date filters.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAnyAsAdmin', Kost::class);

        $rawStatus = $request->input('status');
        $status = is_string($rawStatus) && in_array($rawStatus, self::STATUSES, true)
            ? $rawStatus
            : null;
        $dari = $this->parseDate($request->input('dari'));
        $sampai = $this->parseDate($request->input('sampai'));
        $deletionRequested = $request->input('permintaan_hapus') === '1';

        $query = Kost::query()->with('owner:id,name');

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($dari !== null) {
            $query->whereDate('created_at', '>=', $dari);
        }

        if ($sampai !== null) {
            $query->whereDate('created_at', '<=', $sampai);
        }

        if ($deletionRequested) {
            $query->whereNotNull('deletion_requested_at');
        }

        $kosts = $query
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through($this->kostRow(...));

        return Inertia::render('admin/kosts/index', [
            'kosts' => $kosts,
            'filters' => [
                'status' => $status,
                'dari' => $dari?->toDateString(),
                'sampai' => $sampai?->toDateString(),
                'permintaan_hapus' => $deletionRequested ? '1' : null,
            ],
        ]);
    }

    /**
     * Show one submission with its documents and review history.
     */
    public function show(Kost $kost): Response
    {
        Gate::authorize('viewAsAdmin', Kost::class);

        $kost->load([
            'owner:id,name,email,whatsapp_number',
            'reviewer:id,name',
            'photos',
            'documents',
            'facilities:id,name,icon',
            'kostRules:id,name',
        ]);

        $photos = [];

        foreach ($kost->photos as $photo) {
            $photos[] = [
                'id' => $photo->id,
                'url' => Storage::disk('public')->url($photo->photo_path),
            ];
        }

        $facilities = [];

        foreach ($kost->facilities as $facility) {
            $facilities[] = [
                'id' => $facility->id,
                'name' => $facility->name,
                'icon' => $facility->icon,
            ];
        }

        $rules = [];

        foreach ($kost->kostRules as $rule) {
            $rules[] = [
                'id' => $rule->id,
                'name' => $rule->name,
            ];
        }

        $documentUrls = [];

        foreach ($kost->documents as $document) {
            $documentUrls[$document->type] = PrivateFileUrl::for($document->file_path);
        }

        $configuredRequired = config('uploads.kost_documents_wajib');
        $requiredTypes = is_array($configuredRequired) ? $configuredRequired : [];
        $documents = [];

        foreach (self::DOCUMENT_TYPES as $type) {
            $documents[] = [
                'type' => $type,
                'required' => in_array($type, $requiredTypes, true),
                'uploaded' => isset($documentUrls[$type]),
                'url' => $documentUrls[$type] ?? null,
            ];
        }

        $review = null;

        if ($kost->reviewed_at !== null) {
            $review = [
                'reviewer' => $kost->reviewer?->name,
                'reviewed_at' => $kost->reviewed_at->format('Y-m-d H:i'),
                'reason' => $kost->status_reason,
            ];
        }

        return Inertia::render('admin/kosts/show', [
            'kost' => [
                'id' => $kost->id,
                'name' => $kost->name,
                'type' => $kost->type,
                'city' => $kost->city,
                'address' => $kost->address,
                'description' => $kost->description,
                'status' => $kost->status,
                'status_reason' => $kost->status_reason,
                'deletion_requested_at' => $kost->deletion_requested_at?->format('Y-m-d H:i'),
                'deletion_request_id' => $kost->deletion_request_id,
                'deletion_reason' => $kost->deletion_reason,
                'deletion_rejection_reason' => $kost->deletion_rejection_reason,
                'submitted_at' => $kost->created_at?->format('Y-m-d H:i'),
                'latitude' => $kost->latitude !== '' ? (float) $kost->latitude : null,
                'longitude' => $kost->longitude !== '' ? (float) $kost->longitude : null,
                'owner' => [
                    'name' => $kost->owner?->name,
                    'email' => $kost->owner?->email,
                    'whatsapp_number' => $kost->owner?->whatsapp_number,
                ],
                'photos' => $photos,
                'facilities' => $facilities,
                'rules' => $rules,
                'documents' => $documents,
                'review' => $review,
            ],
            'geoapifyKey' => config('services.geoapify.key'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function kostRow(Kost $kost): array
    {
        return [
            'id' => $kost->id,
            'name' => $kost->name,
            'owner_name' => $kost->owner->name,
            'status' => $kost->status,
            'deletion_requested' => $kost->deletion_requested_at !== null,
            'submitted_at' => $kost->created_at?->format('Y-m-d H:i'),
        ];
    }

    /**
     * Parse a Y-m-d query value, ignoring values that cannot be read as a date.
     */
    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $value);
        } catch (InvalidFormatException) {
            return null;
        }

        return $parsed?->startOfDay();
    }
}
