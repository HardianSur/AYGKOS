<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', Kost::class);

        $owner = $request->user();

        abort_if($owner === null, 401);

        $statusLabels = [
            'menunggu_verifikasi',
            'disetujui',
            'ditolak',
            'ditangguhkan',
            'nonaktif',
        ];

        $statusCounts = array_fill_keys($statusLabels, 0);

        $counts = Kost::query()
            ->selectRaw('status, count(*) as aggregate')
            ->where('owner_id', $owner->id)
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        foreach ($counts as $status => $count) {
            $statusCounts[$status] = (int) $count;
        }

        $occupancy = DB::table('room_types')
            ->join('kosts', 'kosts.id', '=', 'room_types.kost_id')
            ->where('kosts.owner_id', $owner->id)
            ->where('kosts.status', 'disetujui')
            ->whereNull('kosts.deleted_at')
            ->where('room_types.status', 'aktif')
            ->whereNull('room_types.deleted_at')
            ->select([
                'kosts.id as kost_id',
                'kosts.name as kost_name',
                'room_types.id as room_type_id',
                'room_types.name as room_type_name',
                'room_types.total_rooms as total',
                'room_types.available_rooms as available',
            ])
            ->orderBy('kosts.name')
            ->orderBy('room_types.name')
            ->get()
            ->map(fn (object $row): array => [
                'kost_id' => (string) $row->kost_id,
                'kost_name' => (string) $row->kost_name,
                'room_type_id' => (string) $row->room_type_id,
                'room_type_name' => (string) $row->room_type_name,
                'total' => (int) $row->total,
                'available' => (int) $row->available,
                'occupied' => (int) $row->total - (int) $row->available,
                'occupancy_pct' => (int) round(
                    (((int) $row->total - (int) $row->available) / (int) $row->total) * 100,
                ),
            ])
            ->all();

        $roomTotals = [
            'total' => array_sum(array_column($occupancy, 'total')),
            'available' => array_sum(array_column($occupancy, 'available')),
            'occupied' => array_sum(array_column($occupancy, 'occupied')),
        ];

        return Inertia::render('owner/dashboard', [
            'statusCounts' => collect($statusLabels)
                ->map(fn (string $status): array => [
                    'status' => $status,
                    'count' => $statusCounts[$status],
                ])
                ->all(),
            'roomTotals' => $roomTotals,
            'occupancy' => $occupancy,
        ]);
    }
}
