<?php

use App\Models\Kost;
use App\Models\Photo;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    Cache::flush();
    Storage::fake('public');
    config(['services.geoapify.key' => null]);
});

/**
 * @return array<string, mixed>
 */
function roomTypeDetailProps(Kost $kost, RoomType $roomType): array
{
    /** @var array<string, mixed> $props */
    $props = test()
        ->get(route('kosts.rooms.show', [$kost, $roomType]))
        ->assertOk()
        ->inertiaProps();

    return $props;
}

function roomTypeDetailPhoto(RoomType $roomType, string $path, string $category = 'kamar', int $sort = 0): Photo
{
    return $roomType->photos()->create([
        'kost_id' => $roomType->kost_id,
        'category' => $category,
        'photo_path' => $path,
        'sort_order' => $sort,
        'is_primary' => $sort === 0,
    ]);
}

test('an active room type on an approved kost is shown', function () {
    $kost = searchListedKost(['name' => 'Kost Tampil']);
    $roomType = $kost->roomTypes()->firstOrFail();

    $this->get(route('kosts.rooms.show', [$kost, $roomType]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kosts/show')
            ->where('kost.name', 'Kost Tampil')
            ->where('roomType.id', $roomType->id)
            ->where('owner.name', $kost->owner->name)
            ->where('roomType.price_per_month', 900000));
});

test('inactive room types are not found', function () {
    $kost = searchListedKost();
    $roomType = searchRoomType($kost, ['status' => 'nonaktif']);

    $this->get(route('kosts.rooms.show', [$kost, $roomType]))->assertNotFound();
});

test('room types of a non public kost are not found', function (string $status) {
    $kost = searchListedKost(['status' => $status]);
    $roomType = $kost->roomTypes()->firstOrFail();

    $this->get(route('kosts.rooms.show', [$kost, $roomType]))->assertNotFound();
})->with(['menunggu_verifikasi', 'ditolak', 'ditangguhkan']);

test('room types of an inactive owner are not found', function () {
    $kost = searchListedKost(owner: searchOwner(active: false));
    $roomType = $kost->roomTypes()->firstOrFail();

    $this->get(route('kosts.rooms.show', [$kost, $roomType]))->assertNotFound();
});

test('a room type from another kost is not found', function () {
    $first = searchListedKost();
    $second = searchListedKost();

    $this->get(route('kosts.rooms.show', [
        $first,
        $second->roomTypes()->firstOrFail(),
    ]))->assertNotFound();
});

test('the gallery collects this room type and kost level photos only', function () {
    $kost = searchListedKost();
    $roomType = $kost->roomTypes()->firstOrFail();

    roomTypeDetailPhoto($roomType, 'kosts/a/kamar.jpg');

    $kost->photos()->create([
        'room_type_id' => null,
        'category' => 'bangunan',
        'photo_path' => 'kosts/a/bangunan.jpg',
        'sort_order' => 0,
        'is_primary' => true,
    ]);

    $other = searchRoomType($kost);
    roomTypeDetailPhoto($other, 'kosts/a/tipe-lain.jpg');

    $props = roomTypeDetailProps($kost, $roomType);

    /** @var array<int, array{url: string, category: string}> $photos */
    $photos = $props['photos'];
    $urls = array_column($photos, 'url');

    expect(array_column($photos, 'category'))->toContain('kamar', 'bangunan')
        ->and(implode(' ', $urls))->toContain('kamar.jpg', 'bangunan.jpg')
        ->and(implode(' ', $urls))->not->toContain('tipe-lain.jpg');
});

test('the overlay sits on the last photo of the grid', function (int $count, int $expected) {
    $kost = searchListedKost();
    $roomType = $kost->roomTypes()->firstOrFail();

    for ($index = 0; $index < $count; $index++) {
        roomTypeDetailPhoto($roomType, "kosts/a/kamar-{$index}.jpg", 'kamar', $index);
    }

    $props = roomTypeDetailProps($kost, $roomType);

    expect($props['overlayIndex'])->toBe($expected)
        ->and($props['photos'])->toHaveCount($count);
})->with([
    'enam foto' => [6, 4],
    'tiga foto' => [3, 2],
    'tanpa foto' => [0, -1],
]);

test('the whatsapp link carries the kost name, room type, price, and url', function () {
    $customer = User::factory()->create([
        'name' => 'Budi Santoso',
        'role_id' => Role::where('name', 'customer')->value('id'),
    ]);
    $kost = searchListedKost(['name' => 'Kost Melati']);
    $roomType = searchRoomType($kost, ['name' => 'Kamar AC', 'price_per_month' => 900000]);
    $kost->owner->forceFill(['whatsapp_number' => '0812-3456-7890'])->save();

    test()->actingAs($customer);

    $props = roomTypeDetailProps($kost, $roomType);

    $url = route('kosts.rooms.show', [$kost, $roomType]);
    $message = "Halo, saya tertarik dengan Kost Melati - Kamar AC (900.000/bulan). Apakah masih tersedia? Berikut tautan postingannya: {$url}";

    expect($props['whatsappUrl'])
        ->toBe('https://wa.me/6281234567890?text='.rawurlencode($message));
});

test('a logged-in customer with no whatsapp number sees no link', function () {
    $customer = User::factory()->create([
        'role_id' => Role::where('name', 'customer')->value('id'),
    ]);
    $kost = searchListedKost();
    $roomType = $kost->roomTypes()->firstOrFail();
    $kost->owner->forceFill(['whatsapp_number' => null])->save();

    test()->actingAs($customer);

    $props = roomTypeDetailProps($kost, $roomType);

    expect($props['whatsappUrl'])->toBeNull();
});

test('the page offers a report link for the shown room type', function () {
    $kost = searchListedKost();
    $roomType = $kost->roomTypes()->firstOrFail();

    $props = roomTypeDetailProps($kost, $roomType);

    expect($props['reportUrl'])->toBe(route('complaints.create', [
        'kost' => $kost->id,
        'room' => $roomType->id,
    ]))
        ->and($props['canReport'])->toBeTrue();
});

test('a guest sees no whatsapp url and keeps the login redirect', function () {
    $kost = searchListedKost();
    $roomType = $kost->roomTypes()->firstOrFail();
    $kost->owner->forceFill(['whatsapp_number' => '081234567890'])->save();

    $props = roomTypeDetailProps($kost, $roomType);

    expect($props['whatsappUrl'])->toBeNull()
        ->and($props['loginRedirect'])->toBe(
            route('kosts.rooms.show', [$kost, $roomType], false),
        );
});

test('a customer can report from the room type page', function () {
    $kost = searchListedKost();
    $roomType = $kost->roomTypes()->firstOrFail();
    $customer = User::factory()->create([
        'role_id' => Role::where('name', 'customer')->value('id'),
    ]);

    test()->actingAs($customer);

    $props = roomTypeDetailProps($kost, $roomType);

    expect($props['canReport'])->toBeTrue();
});

test('nearby places are sent as a page prop when the provider answers', function () {
    config(['services.geoapify.key' => 'test-key']);

    Http::fake([
        'api.geoapify.com/*' => Http::response([
            'features' => [[
                'properties' => [
                    'name' => 'Stasiun Jatinangor',
                    'distance' => 420,
                    'categories' => ['public_transport'],
                    'lat' => -6.934,
                    'lon' => 107.767,
                ],
            ]],
        ]),
    ]);

    $kost = searchListedKost();
    $roomType = $kost->roomTypes()->firstOrFail();

    $props = roomTypeDetailProps($kost, $roomType);

    expect($props['nearbyPlaces'])->toHaveCount(1)
        ->and($props['nearbyPlaces'][0]['name'])->toBe('Stasiun Jatinangor')
        ->and($props['nearbyPlaces'][0]['latitude'])->toBe(-6.934)
        ->and($props['nearbyPlaces'][0]['longitude'])->toBe(107.767);
});

test('an empty provider answer sends no nearby places', function () {
    config(['services.geoapify.key' => 'test-key']);

    Http::fake([
        'api.geoapify.com/*' => Http::response(['features' => []]),
    ]);

    $kost = searchListedKost();
    $roomType = $kost->roomTypes()->firstOrFail();

    $props = roomTypeDetailProps($kost, $roomType);

    expect($props['nearbyPlaces'])->toBe([]);
});

test('the query count does not grow with facilities and rules', function () {
    $sparse = searchListedKost();
    $sparseRoom = $sparse->roomTypes()->firstOrFail();

    $rich = searchListedKost();
    $richRoom = $rich->roomTypes()->firstOrFail();

    foreach (range(1, 6) as $index) {
        $rich->facilities()->attach(searchFacility('umum', "Fasilitas {$index}")->id);
        $rich->kostRules()->attach(searchRule('kost', "Aturan {$index}")->id);
        $richRoom->facilities()->attach(searchFacility('kamar', "Kamar {$index}")->id);
        $richRoom->rules()->attach(searchRule('kamar', "Kamar aturan {$index}")->id);
    }

    $count = function (Kost $kost, RoomType $roomType): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        test()->get(route('kosts.rooms.show', [$kost, $roomType]))->assertOk();

        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    };

    expect($count($rich, $richRoom))->toBe($count($sparse, $sparseRoom));
});
