<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Http\Requests\Search\SearchKostsRequest;
use App\Models\Facility;
use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Photo;
use App\Models\Rule;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class KostSearchController extends Controller
{
    /**
     * Radius bumi dalam kilometer; satu-satunya sumber untuk Haversine dan
     * konversi derajat pada bounding box.
     */
    private const EARTH_RADIUS_KM = 6371;

    /**
     * Satu derajat lintang dalam kilometer, diturunkan dari radius yang sama
     * dengan Haversine agar bounding box tidak memotong hasil di tepi radius.
     */
    private const KM_PER_LATITUDE_DEGREE = self::EARTH_RADIUS_KM * M_PI / 180;

    /**
     * Batas atas titik yang dikirim ke peta.
     */
    private const MARKER_LIMIT = 200;

    private const PER_PAGE = 12;

    /**
     * Jumlah hari sejak `created_at` sebuah kost masih dianggap baru.
     */
    private const NEW_FOR_DAYS = 14;

    /**
     * Ekspresi jarak Haversine (kilometer) dengan tiga placeholder: lintang
     * pusat, bujur pusat, lalu lintang pusat lagi. Basis data hanya
     * PostgreSQL, jadi fungsi trigonometri SQL boleh dipakai langsung.
     */
    private const DISTANCE_SQL = '('.self::EARTH_RADIUS_KM.' * acos(least(1, cos(radians(?))'
        .' * cos(radians(kosts.latitude))'
        .' * cos(radians(kosts.longitude) - radians(?))'
        .' + sin(radians(?)) * sin(radians(kosts.latitude)))))';

    /**
     * Show the public kost search page.
     */
    public function index(SearchKostsRequest $request): Response
    {
        $aggregates = Kost::activeRoomTypeAggregates();
        $base = $this->baseQuery($request, $aggregates['min_price']);
        $coordinates = $request->coordinates();

        $kosts = (clone $base)
            ->select('kosts.*')
            ->addSelect([
                'min_price' => $aggregates['min_price'],
                'available_rooms' => $aggregates['available_rooms'],
                'favorite_room_type_id' => $aggregates['cheapest_id'],
            ])
            ->with([
                'photos' => fn ($query) => $query->where('is_primary', true),
                'facilities' => fn ($query) => $query->orderBy('facilities.name'),
                'kostRules' => fn ($query) => $query->orderBy('rules.name'),
            ])
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        /** @var array<int, string> $roomTypeIds */
        $roomTypeIds = $kosts->getCollection()
            ->pluck('favorite_room_type_id')
            ->filter()
            ->values()
            ->all();
        $favoriteIds = Favorite::idsByRoomType($request->user(), $roomTypeIds);

        $kosts = $kosts->through(
            fn (Kost $kost): array => $this->card($kost, $coordinates, $favoriteIds),
        );

        $markerRows = (clone $base)
            ->select(['kosts.id', 'kosts.name', 'kosts.latitude', 'kosts.longitude'])
            ->addSelect([
                'min_price' => $aggregates['min_price'],
                'favorite_room_type_id' => $aggregates['cheapest_id'],
            ])
            ->limit(self::MARKER_LIMIT + 1)
            ->get();

        $markers = $markerRows
            ->take(self::MARKER_LIMIT)
            ->map(fn (Kost $kost): array => [
                'id' => $kost->id,
                'name' => $kost->name,
                'latitude' => (float) $kost->latitude,
                'longitude' => (float) $kost->longitude,
                'price_from' => (int) $kost->getAttribute('min_price'),
                'url' => $this->detailUrl($kost),
            ])
            ->values()
            ->all();

        return Inertia::render('search', [
            'kosts' => $kosts,
            'markers' => $markers,
            'markersTruncated' => $markerRows->count() > self::MARKER_LIMIT,
            'filters' => $request->filters(),
            'facilities' => $this->masterOptions(Facility::query()->orderBy('name')->get()),
            'rules' => $this->masterOptions(Rule::query()->orderBy('name')->get()),
            'geoapifyKey' => config('services.geoapify.key'),
            'markerLimit' => self::MARKER_LIMIT,
        ]);
    }

    /**
     * Query dasar yang dipakai bersama oleh daftar kartu dan titik peta.
     *
     * @param  Closure(QueryBuilder): QueryBuilder  $minPrice  subquery harga mulai
     * @return Builder<Kost>
     */
    private function baseQuery(SearchKostsRequest $request, Closure $minPrice): Builder
    {
        $query = Kost::query()->tampilPublik();

        $kota = $request->validated('kota');

        if (is_string($kota) && $kota !== '') {
            $query->where('kosts.city', $kota);
        }

        $tipe = $request->validated('tipe');

        if (is_string($tipe)) {
            $query->where('kosts.type', $tipe);
        }

        if ((bool) $request->validated('tersedia')) {
            $query->whereHas('roomTypes', fn (Builder $roomType) => $roomType
                ->where('status', 'aktif')
                ->where('available_rooms', '>', 0));
        }

        $hargaMin = $request->validated('harga_min');
        $hargaMax = $request->validated('harga_max');

        if ($hargaMin !== null) {
            $query->where($minPrice, '>=', (int) $hargaMin);
        }

        if ($hargaMax !== null) {
            $query->where($minPrice, '<=', (int) $hargaMax);
        }

        $this->applyGroup($query, 'facilities', $request->group('fasilitas_umum'));
        $this->applyGroup($query, 'kostRules', $request->group('aturan_kost'));
        $this->applyRoomGroup($query, 'facilities', $request->group('fasilitas_kamar'));
        $this->applyRoomGroup($query, 'rules', $request->group('aturan_kamar'));

        $coordinates = $request->coordinates();

        if ($coordinates !== null) {
            $this->applyRadius(
                $query,
                $coordinates['latitude'],
                $coordinates['longitude'],
                $request->radius(),
            );
        }

        $this->applySort($query, $request->sort(), $minPrice, $coordinates);

        return $query->orderBy('kosts.id');
    }

    /**
     * Batasi hasil ke radius pencarian: bounding box kasar agar indeks
     * koordinat terpakai, lalu Haversine sebagai syarat akhir.
     *
     * @param  Builder<Kost>  $query
     */
    private function applyRadius(
        Builder $query,
        float $latitude,
        float $longitude,
        float $radiusKm,
    ): void {
        $latitudeDelta = $radiusKm / self::KM_PER_LATITUDE_DEGREE;
        $longitudeDelta = $latitudeDelta / max(cos(deg2rad($latitude)), 0.01);

        $query
            ->whereBetween('kosts.latitude', [$latitude - $latitudeDelta, $latitude + $latitudeDelta])
            ->whereBetween('kosts.longitude', [$longitude - $longitudeDelta, $longitude + $longitudeDelta])
            ->whereRaw(
                self::DISTANCE_SQL.' <= ?',
                [$latitude, $longitude, $latitude, $radiusKm],
            );
    }

    /**
     * @param  Builder<Kost>  $query
     * @param  Closure(QueryBuilder): QueryBuilder  $minPrice
     * @param  array{latitude: float, longitude: float}|null  $coordinates
     */
    private function applySort(
        Builder $query,
        string $sort,
        Closure $minPrice,
        ?array $coordinates,
    ): void {
        match ($sort) {
            'terdekat' => $query->orderByRaw(
                self::DISTANCE_SQL.' asc',
                [
                    $coordinates['latitude'] ?? 0.0,
                    $coordinates['longitude'] ?? 0.0,
                    $coordinates['latitude'] ?? 0.0,
                ],
            ),
            'termurah' => $query->orderBy($minPrice, 'asc'),
            'termahal' => $query->orderBy($minPrice, 'desc'),
            default => $query->orderByDesc('kosts.created_at'),
        };
    }

    /**
     * Setiap ID menjadi klausa tersendiri sehingga semua pilihan wajib
     * terpenuhi, tanpa mewajibkan berada pada tipe kamar yang sama.
     *
     * @param  Builder<Kost>  $query
     * @param  array<int, string>  $ids
     */
    private function applyGroup(Builder $query, string $relation, array $ids): void
    {
        foreach ($ids as $id) {
            $query->whereHas(
                $relation,
                fn (Builder $related) => $related->whereKey($id),
            );
        }
    }

    /**
     * @param  Builder<Kost>  $query
     * @param  array<int, string>  $ids
     */
    private function applyRoomGroup(Builder $query, string $relation, array $ids): void
    {
        foreach ($ids as $id) {
            $query->whereHas('roomTypes', fn (Builder $roomType) => $roomType
                ->where('status', 'aktif')
                ->whereHas($relation, fn (Builder $related) => $related->whereKey($id)));
        }
    }

    /**
     * Bentuk kartu hasil pencarian.
     *
     * @param  array{latitude: float, longitude: float}|null  $coordinates
     * @param  array<string, string>  $favoriteIds
     * @return array<string, mixed>
     */
    private function card(Kost $kost, ?array $coordinates, array $favoriteIds): array
    {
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
            'favorite_room_type_id' => $favoriteRoomTypeId,
            'favorite_id' => $favoriteRoomTypeId === null
                ? null
                : ($favoriteIds[$favoriteRoomTypeId] ?? null),
            'is_new' => $kost->created_at?->gte(now()->subDays(self::NEW_FOR_DAYS)) ?? false,
            'facilities' => $kost->facilities
                ->take(4)
                ->map(fn (Facility $facility): array => [
                    'name' => $facility->name,
                    'icon' => $facility->icon,
                ])
                ->values()
                ->all(),
            'facilities_count' => $kost->facilities->count(),
            'rules' => $kost->kostRules
                ->map(fn (Rule $rule): array => [
                    'id' => $rule->id,
                    'name' => $rule->name,
                ])
                ->values()
                ->all(),
            'rules_count' => $kost->kostRules->count(),
            'distance_label' => $this->distanceLabel($kost, $coordinates),
        ];
    }

    /**
     * Tautan detail tipe kamar termurah aktif, atau null tanpa tipe aktif.
     */
    private function detailUrl(Kost $kost): ?string
    {
        $roomTypeId = $kost->getAttribute('favorite_room_type_id');

        return is_string($roomTypeId)
            ? route('kosts.rooms.show', [$kost->id, $roomTypeId])
            : null;
    }

    /**
     * Jarak kartu dari titik pencarian, hanya ketika pengguna memilih lokasi.
     *
     * @param  array{latitude: float, longitude: float}|null  $coordinates
     */
    private function distanceLabel(Kost $kost, ?array $coordinates): ?string
    {
        if ($coordinates === null) {
            return null;
        }

        $latitude = deg2rad((float) $kost->latitude);
        $longitude = deg2rad((float) $kost->longitude);
        $centerLatitude = deg2rad($coordinates['latitude']);
        $centerLongitude = deg2rad($coordinates['longitude']);

        $kilometers = self::EARTH_RADIUS_KM * acos(min(1.0, cos($centerLatitude)
            * cos($latitude)
            * cos($longitude - $centerLongitude)
            + sin($centerLatitude) * sin($latitude)));

        $distance = $kilometers < 1
            ? number_format($kilometers * 1000, 0, ',', '.').' m'
            : number_format($kilometers, 1, ',', '.').' km';

        return $distance.' dari lokasi';
    }

    /**
     * Pisahkan master fasilitas/aturan per `scope` agar tiap grup filter
     * membaca pilihannya sendiri.
     *
     * @template TModel of Facility|Rule
     *
     * @param  Collection<int, TModel>  $rows
     * @return array<string, array<int, TModel>>
     */
    private function masterOptions(Collection $rows): array
    {
        return $rows
            ->groupBy('scope')
            ->map(fn (Collection $group): array => $group->values()->all())
            ->all();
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
