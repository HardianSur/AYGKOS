<?php

use App\Actions\Kost\CancelKostDeletion;
use App\Actions\Kost\FreezeKostRoomTypes;
use App\Actions\Kost\RequestKostDeletion;
use App\Actions\RoomType\CreateRoomType;
use App\Actions\RoomType\DeleteRoomType;
use App\Actions\RoomType\UpdateRoomType;
use App\Actions\RoomType\UpdateRoomTypeStatus;
use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Notification;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function freezeTestOwner(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', 'pemilik_kost')->value('id'),
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function freezeTestKost(User $owner, array $attributes = []): Kost
{
    return Kost::create(array_merge([
        'owner_id' => $owner->id,
        'name' => 'Kost Beku',
        'address' => 'Jl. Beku No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
        'status' => 'disetujui',
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function freezeTestRoomType(Kost $kost, string $name, string $status, array $attributes = []): RoomType
{
    return RoomType::create(array_merge([
        'kost_id' => $kost->id,
        'name' => $name,
        'price_per_month' => 1500000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'status' => $status,
    ], $attributes));
}

/**
 * @return array<string, mixed>
 */
function freezeTestRoomTypePayload(string $name = 'Kamar Baru'): array
{
    return [
        'name' => $name,
        'price_per_month' => 1500000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'notes' => '',
        'facilities' => [],
        'rules' => [],
        'specifications' => [],
        'photos' => [],
    ];
}

it('freezes every room type when the owner requests deletion', function () {
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner);
    $active = freezeTestRoomType($kost, 'Kamar Aktif', 'aktif');
    $inactive = freezeTestRoomType($kost, 'Kamar Nonaktif', 'nonaktif');

    app(RequestKostDeletion::class)->handle($kost, 'Tidak lagi dikelola.');

    expect($kost->fresh()->deletion_requested_at)->not->toBeNull()
        ->and($active->fresh()->status)->toBe('ditangguhkan')
        ->and($active->fresh()->status_before_freeze)->toBe('aktif')
        ->and($inactive->fresh()->status)->toBe('ditangguhkan')
        ->and($inactive->fresh()->status_before_freeze)->toBe('nonaktif');
});

it('restores each room type to its previous status when the owner cancels', function () {
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner);
    $active = freezeTestRoomType($kost, 'Kamar Aktif', 'aktif');
    $inactive = freezeTestRoomType($kost, 'Kamar Nonaktif', 'nonaktif');

    app(RequestKostDeletion::class)->handle($kost, null);
    app(CancelKostDeletion::class)->handle($kost);

    expect($active->fresh()->status)->toBe('aktif')
        ->and($active->fresh()->status_before_freeze)->toBeNull()
        ->and($inactive->fresh()->status)->toBe('nonaktif')
        ->and($inactive->fresh()->status_before_freeze)->toBeNull();
});

it('restores each room type when an admin rejects the deletion request', function () {
    $admin = User::factory()->create([
        'role_id' => Role::where('name', 'admin')->value('id'),
    ]);
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner);
    $active = freezeTestRoomType($kost, 'Kamar Aktif', 'aktif');
    $inactive = freezeTestRoomType($kost, 'Kamar Nonaktif', 'nonaktif');

    app(RequestKostDeletion::class)->handle($kost, 'Tidak lagi dikelola.');
    $requestId = $kost->fresh()->deletion_request_id;

    $this->actingAs($admin)
        ->post(route('admin.kosts.deletion.reject', $kost), [
            'deletion_request_id' => $requestId,
            'reason' => 'Kost masih memiliki penghuni aktif.',
        ])
        ->assertRedirect(route('admin.kosts.show', $kost));

    expect($active->fresh()->status)->toBe('aktif')
        ->and($active->fresh()->status_before_freeze)->toBeNull()
        ->and($inactive->fresh()->status)->toBe('nonaktif')
        ->and($inactive->fresh()->status_before_freeze)->toBeNull();
});

it('rejects every room type mutation through the owner routes while frozen', function () {
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner);
    $roomType = freezeTestRoomType($kost, 'Kamar Aktif', 'aktif');

    app(RequestKostDeletion::class)->handle($kost, null);

    $this->actingAs($owner)
        ->get(route('owner.kosts.types.index', $kost->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/kosts/types/index')
            ->where('isFrozen', true)
            ->where('roomTypes.0.status', 'ditangguhkan'));

    $this->actingAs($owner)
        ->get(route('owner.kosts.types.create', $kost->id))
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(route('owner.kosts.types.store', $kost->id), freezeTestRoomTypePayload())
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('owner.kosts.types.edit', [$kost->id, $roomType->id]))
        ->assertForbidden();

    $this->actingAs($owner)
        ->put(
            route('owner.kosts.types.update', [$kost->id, $roomType->id]),
            freezeTestRoomTypePayload('Kamar Diubah'),
        )
        ->assertForbidden();

    $this->actingAs($owner)
        ->patch(route('owner.kosts.types.status', [$kost->id, $roomType->id]), ['status' => 'aktif'])
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('owner.kosts.types.destroy', [$kost->id, $roomType->id]))
        ->assertForbidden();

    expect(DB::table('room_types')->count())->toBe(1)
        ->and($roomType->fresh()->name)->toBe('Kamar Aktif')
        ->and($roomType->fresh()->status)->toBe('ditangguhkan');
});

it('rejects room type actions called directly while frozen', function () {
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner);
    $roomType = freezeTestRoomType($kost, 'Kamar Aktif', 'aktif');

    app(RequestKostDeletion::class)->handle($kost, null);

    expect(fn () => app(CreateRoomType::class)->handle($kost, freezeTestRoomTypePayload()))
        ->toThrow(ValidationException::class);

    expect(fn () => app(UpdateRoomType::class)->handle($roomType, freezeTestRoomTypePayload('Kamar Diubah')))
        ->toThrow(ValidationException::class);

    expect(fn () => app(UpdateRoomTypeStatus::class)->handle($roomType, 'aktif'))
        ->toThrow(ValidationException::class);

    expect(fn () => app(DeleteRoomType::class)->handle($roomType))
        ->toThrow(ValidationException::class);

    expect(DB::table('room_types')->count())->toBe(1)
        ->and($roomType->fresh()->name)->toBe('Kamar Aktif')
        ->and($roomType->fresh()->status)->toBe('ditangguhkan')
        ->and($roomType->fresh()->deleted_at)->toBeNull();
});

it('rolls back the deletion request when freezing a room type fails halfway', function () {
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner);
    $active = freezeTestRoomType($kost, 'Kamar Aktif', 'aktif');
    $inactive = freezeTestRoomType($kost, 'Kamar Nonaktif', 'nonaktif');

    $this->app->bind(FreezeKostRoomTypes::class, fn () => new class extends FreezeKostRoomTypes
    {
        public function handle(Kost $kost): void
        {
            RoomType::query()
                ->where('kost_id', $kost->getKey())
                ->where('name', 'Kamar Aktif')
                ->update([
                    'status_before_freeze' => DB::raw('status'),
                    'status' => 'ditangguhkan',
                ]);

            throw new RuntimeException('Pembekuan gagal.');
        }
    });

    expect(fn () => app(RequestKostDeletion::class)->handle($kost, 'Alasan penghapusan.'))
        ->toThrow(RuntimeException::class);

    expect($kost->fresh()->deletion_requested_at)->toBeNull()
        ->and($active->fresh()->status)->toBe('aktif')
        ->and($active->fresh()->status_before_freeze)->toBeNull()
        ->and($inactive->fresh()->status)->toBe('nonaktif')
        ->and($inactive->fresh()->status_before_freeze)->toBeNull()
        ->and(Notification::query()->count())->toBe(0);
});

it('deletes the kost and its frozen room types when an admin approves', function () {
    $admin = User::factory()->create([
        'role_id' => Role::where('name', 'admin')->value('id'),
    ]);
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner);
    $active = freezeTestRoomType($kost, 'Kamar Aktif', 'aktif');
    $inactive = freezeTestRoomType($kost, 'Kamar Nonaktif', 'nonaktif');

    app(RequestKostDeletion::class)->handle($kost, 'Tidak lagi dikelola.');
    $requestId = $kost->fresh()->deletion_request_id;

    $this->actingAs($admin)
        ->post(route('admin.kosts.deletion.approve', $kost), [
            'deletion_request_id' => $requestId,
        ])
        ->assertRedirect(route('admin.kosts.index'));

    expect(DB::table('kosts')->where('id', $kost->id)->exists())->toBeFalse()
        ->and(DB::table('room_types')->whereIn('id', [$active->id, $inactive->id])->exists())->toBeFalse();
});

it('hides frozen room types from public search and marks favorites unavailable', function () {
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner);
    $roomType = freezeTestRoomType($kost, 'Kamar Aktif', 'aktif');
    $customer = User::factory()->create([
        'role_id' => Role::where('name', 'customer')->value('id'),
    ]);
    $favorite = Favorite::create([
        'user_id' => $customer->id,
        'room_type_id' => $roomType->id,
    ]);

    expect(Kost::query()->tampilPublik()->whereKey($kost->id)->exists())->toBeTrue()
        ->and(RoomType::query()->tampilDetail()->whereKey($roomType->id)->exists())->toBeTrue();

    app(RequestKostDeletion::class)->handle($kost, null);

    $favorite->load('roomType.kost.owner');

    expect(Kost::query()->tampilPublik()->whereKey($kost->id)->exists())->toBeFalse()
        ->and(RoomType::query()->tampilDetail()->whereKey($roomType->id)->exists())->toBeFalse()
        ->and($favorite->fresh() !== null)->toBeTrue()
        ->and($favorite->availabilityStatus())->toBe('tidak_tersedia');
});

it('keeps a room type that is already suspended untouched when restoring', function () {
    $owner = freezeTestOwner();
    $kost = freezeTestKost($owner, [
        'deletion_requested_at' => now(),
        'deletion_request_id' => (string) Str::uuid(),
    ]);
    $suspended = freezeTestRoomType($kost, 'Kamar Ditangguhkan', 'ditangguhkan');

    app(CancelKostDeletion::class)->handle($kost);

    expect($suspended->fresh()->status)->toBe('ditangguhkan')
        ->and($suspended->fresh()->status_before_freeze)->toBeNull();
});
