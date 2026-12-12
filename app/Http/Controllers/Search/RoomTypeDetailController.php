<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Photo;
use App\Models\RoomType;
use App\Models\Rule;
use App\Models\Specification;
use App\Models\User;
use App\Services\NearbyPlaces;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class RoomTypeDetailController extends Controller
{
    /**
     * Tampilkan satu tipe kamar pada kost publik beserta konteks kost.
     */
    public function __invoke(
        Kost $kost,
        RoomType $roomType,
        NearbyPlaces $nearbyPlaces,
        Request $request,
    ): Response {
        $roomType = RoomType::query()
            ->tampilDetail()
            ->with([
                'kost.owner',
                'kost.facilities',
                'kost.kostRules',
                'photos',
                'facilities',
                'rules',
                'specifications',
            ])
            ->whereKey($roomType->getKey())
            ->firstOrFail();

        $kost = $roomType->kost;
        $owner = $kost->owner;

        /** @var Collection<int, Photo> $kostPhotos */
        $kostPhotos = $kost->photos()->whereNull('room_type_id')->get();

        $photos = $this->pagePhotos($roomType, $kostPhotos);

        $otherRoomTypes = $this->otherRoomTypes($kost, $roomType);

        /** @var array<int, string> $roomTypeIds */
        $roomTypeIds = $otherRoomTypes->pluck('id')->push($roomType->id)->values()->all();

        // Satu query favorit untuk semua tipe kamar yang tampil di halaman.
        $favoriteIds = Favorite::idsByRoomType($request->user(), $roomTypeIds);

        return Inertia::render('kosts/show', [
            'kost' => [
                'id' => $kost->id,
                'name' => $kost->name,
                'address' => $kost->address,
                'city' => $kost->city,
                'type' => $kost->type,
                'description' => $kost->description,
                'latitude' => (float) $kost->latitude,
                'longitude' => (float) $kost->longitude,
                'facilities' => $this->facilityOptions($kost->facilities),
                'rules' => $this->ruleOptions($kost->kostRules),
            ],
            'roomType' => [
                'id' => $roomType->id,
                'name' => $roomType->name,
                'price_per_month' => $roomType->price_per_month,
                'total_rooms' => $roomType->total_rooms,
                'available_rooms' => $roomType->available_rooms,
                'notes' => $roomType->notes,
                'specifications' => $this->specifications($roomType->specifications),
                'facilities' => $this->facilityOptions($roomType->facilities),
                'rules' => $this->ruleOptions($roomType->rules),
            ],
            'favorite_id' => $favoriteIds[$roomType->id] ?? null,
            'owner' => [
                'name' => $owner->name,
            ],
            'photos' => $photos,
            'overlayIndex' => min(4, count($photos) - 1),
            'otherRoomTypes' => $this->serializeOtherRoomTypes($otherRoomTypes, $favoriteIds, $kostPhotos),
            'whatsappUrl' => $this->whatsappUrl($roomType, $kost, $owner, $request->user()),
            'loginRedirect' => $request->getRequestUri(),
            'reportUrl' => route('complaints.create', [
                'kost' => $kost->id,
                'room' => $roomType->id,
            ]),
            'canReport' => $request->user() === null
                || Gate::allows('create', Complaint::class),
            'nearbyPlaces' => $nearbyPlaces->forCoordinates(
                (float) $kost->latitude,
                (float) $kost->longitude,
            ),
            'geoapifyKey' => config('services.geoapify.key'),
        ]);
    }

    /**
     * Foto halaman: foto tipe kamar ini ditambah foto level kost, foto utama
     * lebih dulu lalu urutan penyimpanan. Foto tipe kamar lain tidak ikut.
     *
     * @param  Collection<int, Photo>  $kostPhotos
     * @return array<int, array{url: string, category: string}>
     */
    private function pagePhotos(RoomType $roomType, Collection $kostPhotos): array
    {
        return $roomType->photos
            ->concat($kostPhotos)
            ->sort(fn (Photo $a, Photo $b): int => ((int) $b->is_primary <=> (int) $a->is_primary)
                ?: ($a->sort_order <=> $b->sort_order))
            ->map(fn (Photo $photo): array => [
                'url' => Storage::disk('public')->url($photo->photo_path),
                'category' => $photo->category,
            ])
            ->values()
            ->all();
    }

    /**
     * Tipe kamar aktif lain pada kost yang sama.
     *
     * @return Collection<int, RoomType>
     */
    private function otherRoomTypes(Kost $kost, RoomType $current): Collection
    {
        return $kost->roomTypes()
            ->tampilDetail()
            ->whereKeyNot($current->getKey())
            ->with(['photos' => fn ($query) => $query->where('is_primary', true)])
            ->orderBy('price_per_month')
            ->orderBy('id')
            ->get();
    }

    /**
     * Bentuk kartu tipe kamar lain, termasuk favorit milik pengguna.
     *
     * @param  Collection<int, RoomType>  $roomTypes
     * @param  array<string, string>  $favoriteIds
     * @param  Collection<int, Photo>  $kostPhotos
     * @return array<int, array<string, mixed>>
     */
    private function serializeOtherRoomTypes(
        Collection $roomTypes,
        array $favoriteIds,
        Collection $kostPhotos,
    ): array {
        $primary = $kostPhotos->firstWhere('is_primary', true);
        $fallbackUrl = $primary instanceof Photo
            ? Storage::disk('public')->url($primary->photo_path)
            : null;

        return $roomTypes
            ->map(function (RoomType $roomType) use ($fallbackUrl, $favoriteIds): array {
                $photo = $roomType->photos->firstWhere('is_primary', true);

                return [
                    'id' => $roomType->id,
                    'name' => $roomType->name,
                    'price_per_month' => $roomType->price_per_month,
                    'available_rooms' => $roomType->available_rooms,
                    'photo_url' => $photo instanceof Photo
                        ? Storage::disk('public')->url($photo->photo_path)
                        : $fallbackUrl,
                    'favorite_id' => $favoriteIds[$roomType->id] ?? null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Specification>  $specifications
     * @return array<int, array{name: string, value: string, unit: string|null, input_type: string}>
     */
    private function specifications(Collection $specifications): array
    {
        return $specifications
            ->map(function (Specification $specification): array {
                $pivot = $specification->getAttribute('pivot');

                return [
                    'name' => $specification->name,
                    'value' => $pivot instanceof Pivot ? (string) $pivot->getAttribute('value') : '',
                    'unit' => $specification->unit,
                    'input_type' => $specification->input_type,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Facility>  $facilities
     * @return array<int, array{name: string, icon: string|null}>
     */
    private function facilityOptions(Collection $facilities): array
    {
        return $facilities
            ->map(fn (Facility $facility): array => [
                'name' => $facility->name,
                'icon' => $facility->icon,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Rule>  $rules
     * @return array<int, array{name: string}>
     */
    private function ruleOptions(Collection $rules): array
    {
        return $rules
            ->map(fn (Rule $rule): array => ['name' => $rule->name])
            ->values()
            ->all();
    }

    /**
     * Tautan WhatsApp pemilik dengan draf pesan berisi nama lengkap Customer, kost, tipe kamar, harga, dan URL posting.
     */
    private function whatsappUrl(RoomType $roomType, Kost $kost, User $owner, ?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        $number = $owner->whatsapp_number;

        if (! is_string($number)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $number);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $price = number_format($roomType->price_per_month, 0, ',', '.');
        $url = route('kosts.rooms.show', [$kost, $roomType]);
        $message = "Halo, saya tertarik dengan {$kost->name} - {$roomType->name} ({$price}/bulan). Apakah masih tersedia? Berikut tautan postingannya: {$url}";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
