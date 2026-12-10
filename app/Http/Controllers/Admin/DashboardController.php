<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** @var list<string> */
    private const KOST_STATUSES = [
        'menunggu_verifikasi',
        'disetujui',
        'ditolak',
        'ditangguhkan',
        'nonaktif',
    ];

    /** @var list<string> */
    private const COMPLAINT_CATEGORIES = [
        'laporan_kost',
        'laporan_pengguna',
        'kendala_sistem',
        'lainnya',
    ];

    /**
     * Show the admin dashboard, where every chart carries its own period.
     */
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAnyAsAdmin', Kost::class);

        /** @var array<string, array{0: ?Carbon, 1: ?Carbon}> $periods */
        $periods = [
            'kost' => $this->period($request, 'kost'),
            'aduan' => $this->period($request, 'aduan'),
            'kategori' => $this->period($request, 'kategori'),
            'pengguna' => $this->period($request, 'pengguna'),
        ];

        [$kostDari, $kostSampai] = $periods['kost'];
        [$aduanDari, $aduanSampai] = $periods['aduan'];
        [$kategoriDari, $kategoriSampai] = $periods['kategori'];
        [$penggunaDari, $penggunaSampai] = $periods['pengguna'];

        $kostStatusCounts = $this->kostStatusCounts($kostDari, $kostSampai);
        $complaintStatusCounts = $this->complaintStatusCounts($aduanDari, $aduanSampai);

        return Inertia::render('dashboard', [
            'kostStatusCounts' => $kostStatusCounts,
            'complaintStatusCounts' => $complaintStatusCounts,
            'complaintCategoryCounts' => $this->complaintCategoryCounts($kategoriDari, $kategoriSampai),
            'userRoleCounts' => $this->userRoleCounts($penggunaDari, $penggunaSampai),
            'availableRooms' => $this->availableRooms(),
            'pendingKosts' => $this->countOf($kostStatusCounts, 'status', 'menunggu_verifikasi'),
            'newComplaints' => $this->countOf($complaintStatusCounts, 'status', 'baru'),
            'filters' => [
                'kost' => $this->periodPayload($periods['kost']),
                'aduan' => $this->periodPayload($periods['aduan']),
                'kategori' => $this->periodPayload($periods['kategori']),
                'pengguna' => $this->periodPayload($periods['pengguna']),
            ],
        ]);
    }

    /**
     * Count kosts per status, filling statuses without rows with zero.
     *
     * @return list<array{status: string, count: int}>
     */
    private function kostStatusCounts(?Carbon $dari, ?Carbon $sampai): array
    {
        $query = Kost::query();
        $this->applyPeriod($query, $dari, $sampai);

        /** @var array<string, int> $counts */
        $counts = $query
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();

        return array_map(fn (string $status): array => [
            'status' => $status,
            'count' => $counts[$status] ?? 0,
        ], self::KOST_STATUSES);
    }

    /**
     * Count complaints per status within the period of the status chart.
     *
     * @return list<array{status: string, count: int}>
     */
    private function complaintStatusCounts(?Carbon $dari, ?Carbon $sampai): array
    {
        $query = Complaint::query();
        $this->applyPeriod($query, $dari, $sampai);

        /** @var array<string, int> $counts */
        $counts = $query
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();

        return array_map(fn (string $status): array => [
            'status' => $status,
            'count' => $counts[$status] ?? 0,
        ], Complaint::STATUSES);
    }

    /**
     * Count complaints per category within the period of the category chart.
     *
     * @return list<array{category: string, count: int}>
     */
    private function complaintCategoryCounts(?Carbon $dari, ?Carbon $sampai): array
    {
        $query = Complaint::query();
        $this->applyPeriod($query, $dari, $sampai);

        /** @var array<string, int> $counts */
        $counts = $query
            ->toBase()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();

        return array_map(fn (string $category): array => [
            'category' => $category,
            'count' => $counts[$category] ?? 0,
        ], self::COMPLAINT_CATEGORIES);
    }

    /**
     * Count users per role, including roles that have no account yet.
     *
     * @return list<array{role: string, count: int}>
     */
    private function userRoleCounts(?Carbon $dari, ?Carbon $sampai): array
    {
        $roles = Role::query()
            ->withCount(['users' => function (Builder $query) use ($dari, $sampai): void {
                $this->applyPeriod($query, $dari, $sampai);
            }])
            ->orderBy('name')
            ->get();

        $counts = [];

        foreach ($roles as $role) {
            $counts[] = [
                'role' => $role->name,
                'count' => (int) $role->users_count,
            ];
        }

        return $counts;
    }

    /**
     * Sum available rooms of active room types on kosts that are not deleted.
     */
    private function availableRooms(): int
    {
        return (int) RoomType::query()
            ->where('status', 'aktif')
            ->whereHas('kost')
            ->sum('available_rooms');
    }

    /**
     * @param  Builder<*>  $query
     */
    private function applyPeriod(Builder $query, ?Carbon $dari, ?Carbon $sampai): void
    {
        if ($dari !== null && $sampai !== null) {
            $query->whereBetween('created_at', [$dari, $sampai]);

            return;
        }

        if ($dari !== null) {
            $query->where('created_at', '>=', $dari);

            return;
        }

        if ($sampai !== null) {
            $query->where('created_at', '<=', $sampai);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function countOf(array $rows, string $key, string $value): int
    {
        foreach ($rows as $row) {
            if (($row[$key] ?? null) === $value) {
                return (int) $row['count'];
            }
        }

        return 0;
    }

    /**
     * Read the period belonging to one chart from `<prefix>_dari`/`<prefix>_sampai`.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function period(Request $request, string $prefix): array
    {
        $dari = $this->parseDate($request->input($prefix.'_dari'));
        $sampai = $this->parseDate($request->input($prefix.'_sampai'))?->endOfDay();

        if ($dari !== null && $sampai !== null && $dari->greaterThan($sampai)) {
            return [null, null];
        }

        return [$dari, $sampai];
    }

    /**
     * @param  array{0: ?Carbon, 1: ?Carbon}  $period
     * @return array{dari: ?string, sampai: ?string}
     */
    private function periodPayload(array $period): array
    {
        return [
            'dari' => $period[0]?->toDateString(),
            'sampai' => $period[1]?->toDateString(),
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

        // createFromFormat rolls impossible dates over (2026-13-45 becomes
        // 2027-02-14), so only accept values that survive a round trip.
        if ($parsed === null || $parsed->format('Y-m-d') !== $value) {
            return null;
        }

        return $parsed->startOfDay();
    }
}
