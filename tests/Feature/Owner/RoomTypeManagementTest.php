<?php

use App\Models\Facility;
use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\Rule;
use App\Models\Specification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function roomTypeTestUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function roomTypeTestOwner(array $attributes = []): User
{
    return roomTypeTestUser('pemilik_kost', array_merge([
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

function roomTypeTestKost(User $owner): Kost
{
    return Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Melati No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function roomTypeTestRoomType(Kost $kost, array $attributes = []): RoomType
{
    return RoomType::create($attributes + [
        'kost_id' => $kost->id,
        'name' => 'Kamar AC',
        'price_per_month' => 1500000,
        'total_rooms' => 4,
        'available_rooms' => 2,
    ]);
}

function roomTypeTestFacility(string $name = 'AC', string $scope = 'kamar'): Facility
{
    return Facility::create(['name' => $name, 'scope' => $scope, 'icon' => 'wind']);
}

function roomTypeTestRule(string $name = 'Hanya untuk satu orang'): Rule
{
    return Rule::create(['name' => $name, 'scope' => 'kamar', 'icon' => 'user']);
}

/**
 * @param  array<int, string>|null  $options
 */
function roomTypeTestSpecification(string $inputType = 'number', ?array $options = null): Specification
{
    return Specification::create([
        'name' => fake()->unique()->word(),
        'input_type' => $inputType,
        'unit' => $inputType === 'number' ? 'm2' : null,
        'options' => $options,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function roomTypeTestPayload(Facility $facility, Specification $specification, array $overrides = []): array
{
    return array_merge([
        'name' => 'Kamar AC',
        'price_per_month' => 1500000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'notes' => '',
        'facilities' => [$facility->id],
        'rules' => [],
        'specifications' => [$specification->id => '12'],
        'photos' => [UploadedFile::fake()->image('kamar.jpg', 800, 600)],
        'photo_categories' => ['kamar'],
    ], $overrides);
}

/**
 * @return array<int, array{0: string, 1: string}>
 */
function roomTypeTestEndpoints(Kost $kost, RoomType $roomType): array
{
    return [
        ['get', route('owner.kosts.types.index', $kost->id)],
        ['get', route('owner.kosts.types.create', $kost->id)],
        ['post', route('owner.kosts.types.store', $kost->id)],
        ['get', route('owner.kosts.types.edit', [$kost->id, $roomType->id])],
        ['put', route('owner.kosts.types.update', [$kost->id, $roomType->id])],
        ['patch', route('owner.kosts.types.status', [$kost->id, $roomType->id])],
        ['delete', route('owner.kosts.types.destroy', [$kost->id, $roomType->id])],
    ];
}

it('shows the room type list to the owner of the kost', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    roomTypeTestRoomType($kost);

    $this->actingAs($owner)
        ->get(route('owner.kosts.types.index', $kost->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/kosts/types/index')
            ->where('kost.id', $kost->id)
            ->has('roomTypes', 1));
});

it('refuses room type pages for an owner of another kost', function () {
    $owner = roomTypeTestOwner();
    $other = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $roomType = roomTypeTestRoomType($kost);

    foreach (roomTypeTestEndpoints($kost, $roomType) as [$method, $url]) {
        $this->actingAs($other)->{$method}($url)->assertForbidden();
    }

    expect(RoomType::count())->toBe(1);
});

it('refuses room type pages for a customer', function () {
    $owner = roomTypeTestOwner();
    $customer = roomTypeTestUser('customer');
    $kost = roomTypeTestKost($owner);
    $roomType = roomTypeTestRoomType($kost);

    foreach (roomTypeTestEndpoints($kost, $roomType) as [$method, $url]) {
        $this->actingAs($customer)->{$method}($url)->assertForbidden();
    }
});

it('refuses room type pages for an inactive owner', function () {
    $owner = roomTypeTestOwner(['is_active' => false]);
    $kost = roomTypeTestKost($owner);
    $roomType = roomTypeTestRoomType($kost);

    foreach (roomTypeTestEndpoints($kost, $roomType) as [$method, $url]) {
        $this->actingAs($owner)->{$method}($url)->assertForbidden();
    }
});

it('answers 404 when the room type does not belong to the kost', function () {
    $owner = roomTypeTestOwner();
    $first = roomTypeTestKost($owner);
    $second = roomTypeTestKost($owner);
    $roomType = roomTypeTestRoomType($second);

    $this->actingAs($owner)
        ->get(route('owner.kosts.types.edit', [$first->id, $roomType->id]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->patch(route('owner.kosts.types.status', [$first->id, $roomType->id]), ['status' => 'aktif'])
        ->assertNotFound();
});

it('creates an inactive room type with its first photo as primary', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facility = roomTypeTestFacility();
    $rule = roomTypeTestRule();
    $specification = roomTypeTestSpecification();

    $this->actingAs($owner)
        ->post(
            route('owner.kosts.types.store', $kost->id),
            roomTypeTestPayload($facility, $specification, ['status' => 'aktif', 'rules' => [$rule->id]]),
        )
        ->assertRedirect(route('owner.kosts.types.index', $kost->id));

    $roomType = RoomType::firstOrFail();
    $photos = $roomType->photos()->orderBy('sort_order')->get();

    expect($roomType->status)->toBe('nonaktif')
        ->and($roomType->facilities()->pluck('facilities.id')->all())->toBe([$facility->id])
        ->and($roomType->rules()->pluck('rules.id')->all())->toBe([$rule->id])
        ->and($roomType->specifications()->first()->pivot->value)->toBe('12')
        ->and($photos)->toHaveCount(1)
        ->and($photos->first()->is_primary)->toBeTrue()
        ->and(Storage::disk('public')->exists($photos->first()->photo_path))->toBeTrue();
});

it('accepts a specification value from its allowed options', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facility = roomTypeTestFacility();
    $specification = roomTypeTestSpecification('number', ['450', '900', '1300', '2200']);

    $this->actingAs($owner)
        ->post(
            route('owner.kosts.types.store', $kost->id),
            roomTypeTestPayload($facility, $specification, [
                'specifications' => [$specification->id => '1300'],
            ]),
        )
        ->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect(RoomType::firstOrFail()->specifications()->first()->pivot->value)->toBe('1300');
});

it('rejects a specification value outside its allowed options without exposing its id', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facility = roomTypeTestFacility();
    $specification = roomTypeTestSpecification('number', ['450', '900']);
    $field = 'specifications.'.$specification->id;

    $response = $this->actingAs($owner)->post(
        route('owner.kosts.types.store', $kost->id),
        roomTypeTestPayload($facility, $specification, [
            'specifications' => [$specification->id => '1300'],
        ]),
    );

    $response->assertSessionHasErrors([$field]);

    $message = session('errors')->get($field)[0];

    expect($message)->toBe('Pilihan '.$specification->name.' tidak valid.')
        ->and($message)->not->toContain($specification->id)
        ->and(RoomType::count())->toBe(0);
});

it('accepts ten photos per category and counts retained photos on update', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facility = roomTypeTestFacility();
    $specification = roomTypeTestSpecification();

    $kamarPhotos = array_map(
        fn (int $index) => UploadedFile::fake()->image("kamar-{$index}.jpg", 400, 300),
        range(1, 10),
    );

    $this->actingAs($owner)->post(
        route('owner.kosts.types.store', $kost->id),
        roomTypeTestPayload($facility, $specification, [
            'photos' => [...$kamarPhotos, UploadedFile::fake()->image('mandi.jpg', 400, 300)],
            'photo_categories' => [...array_fill(0, 10, 'kamar'), 'kamar_mandi'],
        ]),
    )->assertRedirect(route('owner.kosts.types.index', $kost->id));

    $roomType = RoomType::firstOrFail();

    expect($roomType->photos()->count())->toBe(11)
        ->and($roomType->photos()->where('category', 'kamar')->count())->toBe(10);

    $this->actingAs($owner)->put(
        route('owner.kosts.types.update', [$kost->id, $roomType->id]),
        roomTypeTestPayload($facility, $specification, [
            'photos' => [UploadedFile::fake()->image('kamar-baru.jpg', 400, 300)],
            'photo_categories' => ['kamar'],
        ]),
    )->assertSessionHasErrors(['photos']);

    $this->actingAs($owner)->put(
        route('owner.kosts.types.update', [$kost->id, $roomType->id]),
        roomTypeTestPayload($facility, $specification, [
            'photos' => [UploadedFile::fake()->image('mandi-baru.jpg', 400, 300)],
            'photo_categories' => ['kamar_mandi'],
        ]),
    )->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect($roomType->photos()->count())->toBe(12);
});

it('replaces pivots and removes the file of a deleted photo on update', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facilityA = roomTypeTestFacility('AC');
    $facilityB = roomTypeTestFacility('Kasur');
    $specification = roomTypeTestSpecification();

    $this->actingAs($owner)->post(
        route('owner.kosts.types.store', $kost->id),
        roomTypeTestPayload($facilityA, $specification, [
            'facilities' => [$facilityA->id, $facilityB->id],
            'photos' => [
                UploadedFile::fake()->image('satu.jpg', 800, 600),
                UploadedFile::fake()->image('dua.jpg', 800, 600),
            ],
            'photo_categories' => ['kamar', 'kamar_mandi'],
        ]),
    );

    $roomType = RoomType::firstOrFail();
    $primary = $roomType->photos()->where('is_primary', true)->firstOrFail();
    $primaryPath = $primary->photo_path;

    $this->actingAs($owner)->put(
        route('owner.kosts.types.update', [$kost->id, $roomType->id]),
        roomTypeTestPayload($facilityA, $specification, [
            'facilities' => [$facilityA->id],
            'remove_photos' => [$primary->id],
            'photos' => [UploadedFile::fake()->image('baru.jpg', 800, 600)],
        ]),
    )->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect($roomType->facilities()->pluck('facilities.id')->all())->toBe([$facilityA->id])
        ->and($roomType->photos()->count())->toBe(2)
        ->and($roomType->photos()->where('is_primary', true)->count())->toBe(1)
        ->and($roomType->photos()->where('is_primary', true)->first()->id)->not->toBe($primary->id)
        ->and(Storage::disk('public')->exists($primaryPath))->toBeFalse();
});

it('moves the primary marker to the photo selected by the owner', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facility = roomTypeTestFacility();
    $specification = roomTypeTestSpecification();

    $this->actingAs($owner)->post(
        route('owner.kosts.types.store', $kost->id),
        roomTypeTestPayload($facility, $specification, [
            'photos' => [
                UploadedFile::fake()->image('satu.jpg', 800, 600),
                UploadedFile::fake()->image('dua.jpg', 800, 600),
                UploadedFile::fake()->image('tiga.jpg', 800, 600),
            ],
            'photo_categories' => ['kamar', 'kamar', 'kamar_mandi'],
        ]),
    );

    $roomType = RoomType::firstOrFail();
    $third = $roomType->photos()->orderBy('sort_order')->get()[2];

    $this->actingAs($owner)->put(
        route('owner.kosts.types.update', [$kost->id, $roomType->id]),
        roomTypeTestPayload($facility, $specification, [
            'photos' => [],
            'primary_photo_id' => $third->id,
        ]),
    )->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect($roomType->photos()->where('is_primary', true)->pluck('id')->all())->toBe([$third->id]);
});

it('changes only the status when activating and deactivating', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $roomType = roomTypeTestRoomType($kost);

    $this->actingAs($owner)
        ->patch(route('owner.kosts.types.status', [$kost->id, $roomType->id]), ['status' => 'aktif'])
        ->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect($roomType->fresh()->status)->toBe('aktif')
        ->and($roomType->fresh()->name)->toBe('Kamar AC');

    $this->actingAs($owner)
        ->patch(route('owner.kosts.types.status', [$kost->id, $roomType->id]), ['status' => 'nonaktif'])
        ->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect($roomType->fresh()->status)->toBe('nonaktif');
});

it('soft-deletes a room type, removes its files, and frees its name', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facility = roomTypeTestFacility();
    $specification = roomTypeTestSpecification();

    $this->actingAs($owner)->post(
        route('owner.kosts.types.store', $kost->id),
        roomTypeTestPayload($facility, $specification),
    );

    $roomType = RoomType::firstOrFail();
    $path = $roomType->photos()->first()->photo_path;
    $photoRows = $roomType->photos()->count();

    $this->actingAs($owner)
        ->delete(route('owner.kosts.types.destroy', [$kost->id, $roomType->id]))
        ->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect(RoomType::find($roomType->id))->toBeNull()
        ->and(RoomType::withTrashed()->find($roomType->id)->trashed())->toBeTrue()
        ->and($roomType->photos()->count())->toBe($photoRows)
        ->and(Storage::disk('public')->exists($path))->toBeFalse();

    $this->actingAs($owner)->post(
        route('owner.kosts.types.store', $kost->id),
        roomTypeTestPayload($facility, $specification),
    )->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect(RoomType::count())->toBe(1);
});

it('does not leave a written file behind when the transaction fails', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facility = roomTypeTestFacility();
    $specification = roomTypeTestSpecification();

    RoomType::creating(fn () => throw new RuntimeException('Gagal disengaja.'));

    $this->withoutExceptionHandling();

    try {
        expect(fn () => $this->actingAs($owner)->post(
            route('owner.kosts.types.store', $kost->id),
            roomTypeTestPayload($facility, $specification),
        ))->toThrow(RuntimeException::class);
    } finally {
        RoomType::flushEventListeners();
    }

    expect(RoomType::count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('rejects invalid room type payloads', function (callable $overrides, string $errorField) {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $facility = roomTypeTestFacility();
    $unrelatedFacility = roomTypeTestFacility('WiFi', 'umum');
    $specification = roomTypeTestSpecification();

    roomTypeTestRoomType($kost);
    $before = RoomType::count();
    $payload = roomTypeTestPayload($facility, $specification, $overrides($facility, $specification, $unrelatedFacility));
    $field = str_replace('{specification}', $specification->id, $errorField);

    $this->actingAs($owner)
        ->post(route('owner.kosts.types.store', $kost->id), $payload)
        ->assertSessionHasErrors([$field]);

    expect(RoomType::count())->toBe($before);
})->with([
    'available over total' => [
        fn () => ['available_rooms' => 5, 'total_rooms' => 3],
        'available_rooms',
    ],
    'duplicate name' => [
        fn () => ['name' => 'Kamar AC'],
        'name',
    ],
    'zero price' => [
        fn () => ['price_per_month' => 0],
        'price_per_month',
    ],
    'facility outside kamar scope' => [
        fn (Facility $facility, Specification $specification, Facility $umum) => ['facilities' => [$umum->id]],
        'facilities.0',
    ],
    'text in a number specification' => [
        fn (Facility $facility, Specification $specification) => ['specifications' => [$specification->id => 'abc']],
        'specifications.{specification}',
    ],
    'more than ten photos' => [
        fn () => ['photos' => array_map(
            fn (int $index) => UploadedFile::fake()->image("foto-{$index}.jpg", 400, 300),
            range(1, 11),
        )],
        'photos',
    ],
]);

it('updates only available_rooms through the quick action', function () {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $roomType = roomTypeTestRoomType($kost, ['available_rooms' => 2]);

    $this->actingAs($owner)
        ->patch(route('owner.room-types.available-rooms.update', [$kost->id, $roomType->id]), [
            'available_rooms' => 0,
        ])
        ->assertRedirect(route('owner.kosts.types.index', $kost->id));

    expect($roomType->fresh()->available_rooms)->toBe(0)
        ->and($roomType->fresh()->name)->toBe('Kamar AC')
        ->and($roomType->fresh()->total_rooms)->toBe(4)
        ->and($roomType->fresh()->price_per_month)->toBe(1500000);
});

it('rejects quick available_rooms values outside the room type range', function (mixed $value) {
    $owner = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $roomType = roomTypeTestRoomType($kost, ['available_rooms' => 2]);

    $this->actingAs($owner)
        ->from(route('owner.kosts.types.index', $kost->id))
        ->patch(route('owner.room-types.available-rooms.update', [$kost->id, $roomType->id]), [
            'available_rooms' => $value,
        ])
        ->assertSessionHasErrors(['available_rooms']);

    expect($roomType->fresh()->available_rooms)->toBe(2);
})->with([
    'over total' => [5],
    'negative' => [-1],
    'decimal' => [1.5],
    'non numeric' => ['abc'],
]);

it('forbids the quick available_rooms action for another owner and a frozen kost', function () {
    $owner = roomTypeTestOwner();
    $other = roomTypeTestOwner();
    $kost = roomTypeTestKost($owner);
    $roomType = roomTypeTestRoomType($kost, ['available_rooms' => 2]);

    $this->actingAs($other)
        ->patch(route('owner.room-types.available-rooms.update', [$kost->id, $roomType->id]), [
            'available_rooms' => 3,
        ])
        ->assertForbidden();

    $kost->forceFill(['deletion_requested_at' => now()])->save();

    $this->actingAs($owner)
        ->patch(route('owner.room-types.available-rooms.update', [$kost->id, $roomType->id]), [
            'available_rooms' => 3,
        ])
        ->assertForbidden();

    expect($roomType->fresh()->available_rooms)->toBe(2);
});
