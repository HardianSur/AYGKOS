<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Kost;
use App\Models\Photo;
use App\Models\RoomType;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
    public function __invoke(): Response
    {
        $kosts = Kost::query()
            ->select('kosts.*')
            ->addSelect([
                'min_price' => RoomType::query()
                    ->selectRaw('min(price_per_month)')
                    ->whereColumn('room_types.kost_id', 'kosts.id')
                    ->where('room_types.status', 'aktif'),
                'available_rooms' => RoomType::query()
                    ->selectRaw('coalesce(sum(available_rooms), 0)')
                    ->whereColumn('room_types.kost_id', 'kosts.id')
                    ->where('room_types.status', 'aktif'),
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
            ->get()
            ->map(fn (Kost $kost): array => [
                'id' => $kost->id,
                'name' => $kost->name,
                'city' => $kost->city,
                'type' => $kost->type,
                'photo_url' => $this->primaryPhotoUrl($kost),
                'price_from' => (int) $kost->getAttribute('min_price'),
                'available_rooms' => (int) $kost->getAttribute('available_rooms'),
                'is_new' => $kost->created_at?->gte(now()->subDays(self::NEW_FOR_DAYS)) ?? false,
                'facilities' => $kost->facilities
                    ->take(4)
                    ->map(fn (Facility $facility): array => [
                        'name' => $facility->name,
                        'icon' => $facility->icon,
                    ])
                    ->values()
                    ->all(),
            ]);

        return Inertia::render('landing', [
            'kosts' => $kosts,
            'cities' => $this->citiesOf($kosts->pluck('city')->all()),
        ]);
    }

    /**
     * Ringkas kota asal kost yang tampil, urut kemunculan pada daftar.
     *
     * @param  array<int, mixed>  $cities
     * @return list<array{name: string, photo_url: string|null, kost_count: int}>
     */
    private function citiesOf(array $cities): array
    {
        $counts = [];

        foreach ($cities as $city) {
            $name = (string) $city;
            $counts[$name] = ($counts[$name] ?? 0) + 1;
        }

        $result = [];

        foreach ($counts as $name => $count) {
            $result[] = [
                'name' => (string) $name,
                'photo_url' => $this->cityPhotoUrl((string) $name),
                'kost_count' => $count,
            ];
        }

        return array_slice($result, 0, 4);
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
     * Get the city illustration shipped in `public/images/landing`, when one exists.
     */
    private function cityPhotoUrl(string $city): ?string
    {
        $path = 'images/landing/city-'.Str::slug($city).'.webp';

        return file_exists(public_path($path)) ? '/'.$path : null;
    }
}
