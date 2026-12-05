<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Favorite\AddFavorite;
use App\Actions\Favorite\RemoveFavorite;
use App\Actions\Favorite\RemoveFavorites;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\DestroyFavoritesRequest;
use App\Http\Requests\Customer\ListFavoritesRequest;
use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Photo;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class FavoriteController extends Controller
{
    /**
     * Jumlah favorit per halaman.
     */
    private const PER_PAGE = 12;

    /**
     * Show the customer's favorite room types, newest first.
     */
    public function index(ListFavoritesRequest $request): Response
    {
        Gate::authorize('viewAny', Favorite::class);

        $type = $request->validated('tipe');

        $favorites = $request->user()
            ->favorites()
            ->when(is_string($type), fn ($query) => $query->whereHas(
                'roomType',
                fn ($roomType) => $roomType
                    ->withTrashed()
                    ->whereHas(
                        'kost',
                        fn ($kost) => $kost->withTrashed()->where('type', $type),
                    ),
            ))
            ->with([
                'roomType.photos' => fn ($query) => $query->where('is_primary', true),
                'roomType.kost' => fn ($query) => $query->withTrashed(),
                'roomType.kost.photos' => fn ($query) => $query->where('is_primary', true),
                'roomType.kost.owner',
            ])
            ->latest()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Favorite $favorite): array => $this->row($favorite));

        return Inertia::render('customer/favorites/index', [
            'favorites' => $favorites,
            'filters' => [
                'tipe' => is_string($type) ? $type : null,
            ],
        ]);
    }

    /**
     * Save a room type as a favorite. Adding the same pair twice is a no-op.
     */
    public function store(
        Request $request,
        RoomType $roomType,
        AddFavorite $addFavorite,
    ): RedirectResponse {
        Gate::authorize('create', Favorite::class);

        abort_unless(
            RoomType::query()->tampilDetail()->whereKey($roomType->getKey())->exists(),
            404,
        );

        $addFavorite->handle($request->user(), $roomType);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tipe kamar disimpan ke favorit.',
        ]);

        return back();
    }

    /**
     * Remove several favorites selected by the customer in one request.
     */
    public function destroyAll(
        DestroyFavoritesRequest $request,
        RemoveFavorites $removeFavorites,
    ): RedirectResponse {
        Gate::authorize('deleteAny', Favorite::class);

        $ids = $request->validated('ids');
        $ids = is_array($ids) ? array_values(array_filter($ids, 'is_string')) : [];

        $removed = $removeFavorites->handle($request->user(), $ids);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $removed.' favorit dihapus.',
        ]);

        return back();
    }

    /**
     * Remove one of the customer's favorites.
     */
    public function destroy(
        Favorite $favorite,
        RemoveFavorite $removeFavorite,
    ): RedirectResponse {
        Gate::authorize('delete', $favorite);

        $removeFavorite->handle($favorite);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tipe kamar dihapus dari favorit.',
        ]);

        return back();
    }

    /**
     * Bentuk satu baris favorit. Status dihitung dari relasi yang sudah dimuat.
     *
     * @return array<string, mixed>
     */
    private function row(Favorite $favorite): array
    {
        $roomType = $favorite->roomType;
        $kost = $roomType?->kost;

        return [
            'id' => $favorite->id,
            'room_type_id' => $roomType?->id,
            'room_type_name' => $roomType?->name,
            'kost_id' => $kost?->id,
            'kost_name' => $kost?->name,
            'city' => $kost?->city,
            'kost_type' => $kost?->type,
            'price_per_month' => $roomType?->price_per_month,
            'available_rooms' => $roomType?->available_rooms,
            'status' => $favorite->availabilityStatus(),
            'photo_url' => $this->photoUrl($roomType),
            'whatsapp_url' => $this->whatsappUrl($roomType, $kost),
        ];
    }

    /**
     * Tautan WhatsApp pemilik dengan pesan awal berisi nama kamar dan kost.
     */
    private function whatsappUrl(?RoomType $roomType, ?Kost $kost): ?string
    {
        $number = $kost?->owner?->whatsapp_number;

        if ($roomType === null || $kost === null || ! is_string($number)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $number);

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $message = "Halo, saya tertarik dengan {$roomType->name} di {$kost->name}. Apakah masih tersedia?";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    /**
     * Foto utama tipe kamar, lalu foto utama kost sebagai cadangan.
     */
    private function photoUrl(?RoomType $roomType): ?string
    {
        $photo = $roomType?->photos->firstWhere('is_primary', true)
            ?? $roomType?->kost?->photos->firstWhere('is_primary', true);

        if (! $photo instanceof Photo) {
            return null;
        }

        return Storage::disk('public')->url($photo->photo_path);
    }
}
