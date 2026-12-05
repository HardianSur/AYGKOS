<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    /**
     * Jumlah hari sejak `created_at` sebuah kost masih dianggap baru.
     */
    private const NEW_FOR_DAYS = 14;

    /**
     * Show the public landing page with the latest approved kosts.
     */
    public function __invoke(Request $request): Response
    {
        $aggregates = Kost::activeRoomTypeAggregates();

        $kostRows = Kost::query()
            ->select('kosts.*')
            ->addSelect([
                'min_price' => $aggregates['min_price'],
                'available_rooms' => $aggregates['available_rooms'],
                'favorite_room_type_id' => $aggregates['cheapest_id'],
            ])
            ->where('status', 'disetujui')
            ->whereHas('owner', fn ($query) => $query->where('is_active', true))
            ->whereHas('roomTypes', fn ($query) => $query->where('status', 'aktif'))
            ->with([
                'photos' => fn ($query) => $query->where('is_primary', true),
                'facilities' => fn ($query) => $query->orderBy('facilities.name'),
            ])
            ->latest()
            ->limit(6)
            ->get();

        /** @var array<int, string> $roomTypeIds */
        $roomTypeIds = $kostRows->pluck('favorite_room_type_id')->filter()->values()->all();
        $favoriteIds = Favorite::idsByRoomType($request->user(), $roomTypeIds);

        $kosts = $kostRows->map(function (Kost $kost) use ($favoriteIds): array {
            $favoriteRoomTypeId = $kost->getAttribute('favorite_room_type_id');
            $favoriteRoomTypeId = is_string($favoriteRoomTypeId) ? $favoriteRoomTypeId : null;

            return [
                'id' => $kost->id,
                'name' => $kost->name,
                'city' => $kost->city,
                'type' => $kost->type,
                'photo_url' => $this->primaryPhotoUrl($kost),
                'price_from' => (int) $kost->getAttribute('min_price'),
                'available_rooms' => (int) $kost->getAttribute('available_rooms'),
                'is_new' => $kost->created_at?->gte(now()->subDays(self::NEW_FOR_DAYS)) ?? false,
                'favorite_room_type_id' => $favoriteRoomTypeId,
                'favorite_id' => $favoriteRoomTypeId === null
                    ? null
                    : ($favoriteIds[$favoriteRoomTypeId] ?? null),
                'facilities' => $kost->facilities
                    ->take(4)
                    ->map(fn (Facility $facility): array => [
                        'name' => $facility->name,
                        'icon' => $facility->icon,
                    ])
                    ->values()
                    ->all(),
            ];
        });

        return Inertia::render('landing', [
            'kosts' => $kosts,
            'cityCount' => $kosts->pluck('city')->unique()->count(),
            'geoapifyKey' => config('services.geoapify.key'),
        ]);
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
}
