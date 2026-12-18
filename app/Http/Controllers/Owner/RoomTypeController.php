<?php

namespace App\Http\Controllers\Owner;

use App\Actions\RoomType\CreateRoomType;
use App\Actions\RoomType\DeleteRoomType;
use App\Actions\RoomType\UpdateAvailableRooms;
use App\Actions\RoomType\UpdateRoomType;
use App\Actions\RoomType\UpdateRoomTypeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RoomType\StoreRoomTypeRequest;
use App\Http\Requests\RoomType\UpdateAvailableRoomsRequest;
use App\Http\Requests\RoomType\UpdateRoomTypeRequest;
use App\Models\Facility;
use App\Models\Kost;
use App\Models\Photo;
use App\Models\RoomType;
use App\Models\Rule;
use App\Models\Specification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class RoomTypeController extends Controller
{
    public function index(Kost $kost): Response
    {
        Gate::authorize('viewAny', [RoomType::class, $kost]);

        $roomTypes = $kost->roomTypes()
            ->with('photos')
            ->latest()
            ->get()
            ->map(fn (RoomType $roomType): array => [
                'id' => $roomType->id,
                'name' => $roomType->name,
                'price_per_month' => $roomType->price_per_month,
                'total_rooms' => $roomType->total_rooms,
                'available_rooms' => $roomType->available_rooms,
                'notes' => $roomType->notes,
                'status' => $roomType->status,
                'photo_url' => $this->primaryPhotoUrl($roomType),
            ])
            ->values()
            ->all();

        return Inertia::render('owner/kosts/types/index', [
            'kost' => ['id' => $kost->id, 'name' => $kost->name],
            'roomTypes' => $roomTypes,
            'isFrozen' => $kost->deletion_requested_at !== null,
        ]);
    }

    public function create(Kost $kost): Response
    {
        Gate::authorize('create', [RoomType::class, $kost]);

        return Inertia::render('owner/kosts/types/create', [
            'kost' => ['id' => $kost->id, 'name' => $kost->name],
            'facilities' => $this->facilities(),
            'rules' => $this->rules(),
            'specifications' => $this->specifications(),
        ]);
    }

    public function store(
        StoreRoomTypeRequest $request,
        Kost $kost,
        CreateRoomType $createRoomType,
    ): RedirectResponse {
        Gate::authorize('create', [RoomType::class, $kost]);

        $createRoomType->handle($kost, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tipe kamar ditambahkan berstatus nonaktif.',
        ]);

        return to_route('owner.kosts.types.index', $kost->id);
    }

    public function edit(Kost $kost, RoomType $roomType): Response
    {
        $this->ensureBelongsToKost($kost, $roomType);
        Gate::authorize('update', $roomType);

        $roomType->load(['photos', 'facilities', 'rules', 'specifications']);

        return Inertia::render('owner/kosts/types/edit', [
            'kost' => ['id' => $kost->id, 'name' => $kost->name],
            'roomType' => [
                'id' => $roomType->id,
                'name' => $roomType->name,
                'price_per_month' => $roomType->price_per_month,
                'total_rooms' => $roomType->total_rooms,
                'available_rooms' => $roomType->available_rooms,
                'notes' => $roomType->notes,
                'status' => $roomType->status,
                'facilities' => $roomType->facilities->pluck('id')->all(),
                'rules' => $roomType->rules->pluck('id')->all(),
                'specifications' => DB::table('room_type_specifications')
                    ->where('room_type_id', $roomType->id)
                    ->pluck('value', 'specification_id')
                    ->all(),
                'photos' => $roomType->photos
                    ->sortBy('sort_order')
                    ->map(fn (Photo $photo): array => [
                        'id' => $photo->id,
                        'url' => Storage::disk('public')->url($photo->photo_path),
                        'category' => $photo->category,
                        'is_primary' => $photo->is_primary,
                    ])
                    ->values()
                    ->all(),
            ],
            'facilities' => $this->facilities(),
            'rules' => $this->rules(),
            'specifications' => $this->specifications(),
        ]);
    }

    public function update(
        UpdateRoomTypeRequest $request,
        Kost $kost,
        RoomType $roomType,
        UpdateRoomType $updateRoomType,
    ): RedirectResponse {
        $this->ensureBelongsToKost($kost, $roomType);
        Gate::authorize('update', $roomType);

        $updateRoomType->handle($roomType, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tipe kamar diperbarui.',
        ]);

        return to_route('owner.kosts.types.index', $kost->id);
    }

    public function changeStatus(
        Request $request,
        Kost $kost,
        RoomType $roomType,
        UpdateRoomTypeStatus $updateRoomTypeStatus,
    ): RedirectResponse {
        $this->ensureBelongsToKost($kost, $roomType);
        Gate::authorize('changeStatus', $roomType);

        $status = (string) $request->validate([
            'status' => ['required', 'string', 'in:aktif,nonaktif'],
        ])['status'];

        $updateRoomTypeStatus->handle($roomType, $status);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === 'aktif'
                ? 'Tipe kamar diaktifkan.'
                : 'Tipe kamar dinonaktifkan.',
        ]);

        return to_route('owner.kosts.types.index', $kost->id);
    }

    public function updateAvailableRooms(
        UpdateAvailableRoomsRequest $request,
        Kost $kost,
        RoomType $roomType,
        UpdateAvailableRooms $updateAvailableRooms,
    ): RedirectResponse {
        $this->ensureBelongsToKost($kost, $roomType);
        Gate::authorize('update', $roomType);

        $updateAvailableRooms->handle($roomType, (int) $request->validated()['available_rooms']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kamar tersedia diperbarui.',
        ]);

        return to_route('owner.kosts.types.index', $kost->id);
    }

    public function destroy(
        Kost $kost,
        RoomType $roomType,
        DeleteRoomType $deleteRoomType,
    ): RedirectResponse {
        $this->ensureBelongsToKost($kost, $roomType);
        Gate::authorize('delete', $roomType);

        $deleteRoomType->handle($roomType);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tipe kamar dihapus.',
        ]);

        return to_route('owner.kosts.types.index', $kost->id);
    }

    private function ensureBelongsToKost(Kost $kost, RoomType $roomType): void
    {
        if ($roomType->kost_id !== $kost->id) {
            abort(404);
        }
    }

    private function primaryPhotoUrl(RoomType $roomType): ?string
    {
        $photo = $roomType->photos->firstWhere('is_primary', true);

        if (! $photo instanceof Photo) {
            return null;
        }

        return Storage::disk('public')->url($photo->photo_path);
    }

    /**
     * @return array<int, array{id: string, name: string, icon: string}>
     */
    private function facilities(): array
    {
        return Facility::query()
            ->where('scope', 'kamar')
            ->orderBy('name')
            ->get()
            ->map(fn (Facility $facility): array => [
                'id' => $facility->id,
                'name' => $facility->name,
                'icon' => $facility->icon,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{id: string, name: string, icon: string}>
     */
    private function rules(): array
    {
        return Rule::query()
            ->where('scope', 'kamar')
            ->orderBy('name')
            ->get()
            ->map(fn (Rule $rule): array => [
                'id' => $rule->id,
                'name' => $rule->name,
                'icon' => $rule->icon,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{id: string, name: string, input_type: string, unit: string|null, options: array<int, string>|null}>
     */
    private function specifications(): array
    {
        return Specification::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Specification $specification): array => [
                'id' => $specification->id,
                'name' => $specification->name,
                'input_type' => $specification->input_type,
                'unit' => $specification->unit,
                'options' => $specification->options,
            ])
            ->values()
            ->all();
    }
}
