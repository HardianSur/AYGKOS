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
use Illuminate\Support\Collection;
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
     * Show the admin dashboard with totals filtered by an optional period.
     */
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAnyAsAdmin', Kost::class);

        $dari = $this->parseDate($request->input('dari'));
        $sampai = $this->parseDate($request->input('sampai'))?->endOfDay();

        if ($dari !== null && $sampai !== null && $dari->greaterThan($sampai)) {
            $dari = null;
            $sampai = null;
        }

        $kostStatusCounts = $this->kostStatusCounts($dari, $sampai);
        [$complaintStatusCounts, $complaintCategoryCounts] = $this->complaintCounts($dari, $sampai);

        return Inertia::render('dashboard', [
            'kostStatusCounts' => $kostStatusCounts,
            'complaintStatusCounts' => $complaintStatusCounts,
            'complaintCategoryCounts' => $complaintCategoryCounts,
            'userRoleCounts' => $this->userRoleCounts($dari, $sampai),
            'availableRooms' => $this->availableRooms(),
            'pendingKosts' => $this->countOf($kostStatusCounts, 'status', 'menunggu_verifikasi'),
            'newComplaints' => $this->countOf($complaintStatusCounts, 'status', 'baru'),
            'filters' => [
                'dari' => $dari?->toDateString(),
                'sampai' => $sampai?->toDateString(),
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
     * Count complaints per status and per category in one grouped query.
     *
     * @return array{0: list<array{status: string, count: int}>, 1: list<array{category: string, count: int}>}
     */
    private function complaintCounts(?Carbon $dari, ?Carbon $sampai): array
    {
        $query = Complaint::query();
        $this->applyPeriod($query, $dari, $sampai);

        /** @var Collection<int, object{status: string, category: string, total: int|string}> $rows */
        $rows = $query
            ->toBase()
            ->selectRaw('status, category, count(*) as total')
            ->groupBy('status', 'category')
            ->get();

        /** @var array<string, int> $statusTotals */
        $statusTotals = [];
        /** @var array<string, int> $categoryTotals */
        $categoryTotals = [];

        foreach ($rows as $row) {
            $total = (int) $row->total;

            $statusTotals[$row->status] = ($statusTotals[$row->status] ?? 0) + $total;
            $categoryTotals[$row->category] = ($categoryTotals[$row->category] ?? 0) + $total;
        }

        $statusCounts = array_map(fn (string $status): array => [
            'status' => $status,
            'count' => $statusTotals[$status] ?? 0,
        ], Complaint::STATUSES);

        $categoryCounts = array_map(fn (string $category): array => [
            'category' => $category,
            'count' => $categoryTotals[$category] ?? 0,
        ], self::COMPLAINT_CATEGORIES);

        return [$statusCounts, $categoryCounts];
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
