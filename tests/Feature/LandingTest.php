<?php

use App\Models\Facility;
use App\Models\Kost;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Create an approved kost owned by the given user.
 *
 * @param  array<string, mixed>  $attributes
 */
function landingKost(User $owner, array $attributes = [], ?CarbonInterface $createdAt = null): Kost
{
    $kost = Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost '.fake()->unique()->word(),
        'address' => 'Jl. Contoh No. 1',
        'city' => 'Jatinangor',
        'latitude' => -6.9333,
        'longitude' => 107.7667,
        'type' => 'campur',
        'status' => 'disetujui',
        ...$attributes,
    ]);

    if ($createdAt instanceof CarbonInterface) {
        $kost->forceFill(['created_at' => $createdAt])->save();
    }

    return $kost;
}

function landingOwner(): User
{
    return User::factory()->create([
        'role_id' => Role::where('name', 'pemilik_kost')->value('id'),
        'whatsapp_number' => fake()->unique()->numerify('62812#######'),
        'whatsapp_verified_at' => now(),
    ]);
}

/**
 * Get or create a facility master row and return its id.
 */
function facilityId(string $name, string $icon): string
{
    return Facility::firstOrCreate(['name' => $name], ['scope' => 'kamar', 'icon' => $icon])->id;
}

test('guests can view the landing page', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->where('auth.user', null));
});

test('users of every role can view the landing page without being redirected', function (string $role) {
    $user = User::factory()->create([
        'role_id' => Role::where('name', $role)->value('id'),
        'whatsapp_number' => '628123456789',
        'whatsapp_verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->where('auth.user.name', $user->name));
})->with(['customer', 'pemilik_kost', 'admin']);

test('only approved kosts from active owners are listed', function () {
    $owner = landingOwner();

    $listed = landingKost($owner, ['name' => 'Kost Tampil']);
    $listed->roomTypes()->create([
        'name' => 'Kamar A',
        'price_per_month' => 900000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'status' => 'aktif',
    ]);
    landingKost($owner, ['name' => 'Kost Menunggu', 'status' => 'menunggu_verifikasi']);
    landingKost($owner, ['name' => 'Kost Ditolak', 'status' => 'ditolak']);
    landingKost($owner, ['name' => 'Kost Dihapus', 'status' => 'disetujui'])->delete();

    $inactiveOwner = landingOwner();
    $inactiveOwner->forceFill(['is_active' => false])->save();
    $hidden = landingKost($inactiveOwner, ['name' => 'Kost Pemilik Nonaktif']);
    $hidden->roomTypes()->create([
        'name' => 'Kamar B',
        'price_per_month' => 800000,
        'total_rooms' => 2,
        'available_rooms' => 1,
        'status' => 'aktif',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->has('kosts', 1)
            ->where('kosts.0.name', 'Kost Tampil'));
});

test('kosts without an active room type are skipped', function () {
    $owner = landingOwner();

    $withoutActive = landingKost($owner, ['name' => 'Kost Tanpa Tipe Aktif']);
    $withoutActive->roomTypes()->create([
        'name' => 'Kamar Nonaktif',
        'price_per_month' => 700000,
        'total_rooms' => 3,
        'available_rooms' => 3,
        'status' => 'nonaktif',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->has('kosts', 0)
            ->has('cities', 0));
});

test('at most six kosts are listed newest first', function () {
    $owner = landingOwner();

    foreach (range(1, 8) as $index) {
        $kost = landingKost(
            $owner,
            ['name' => "Kost Urut {$index}"],
            now()->subMinutes(10 - $index),
        );

        $kost->roomTypes()->create([
            'name' => 'Kamar A',
            'price_per_month' => 1000000,
            'total_rooms' => 2,
            'available_rooms' => 1,
            'status' => 'aktif',
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->has('kosts', 6)
            ->where('kosts.0.name', 'Kost Urut 8')
            ->where('kosts.5.name', 'Kost Urut 3'));
});

test('a kost card exposes its primary photo, lowest active price and available rooms', function () {
    $owner = landingOwner();

    $kost = landingKost($owner, [
        'name' => 'Kost Kartu',
        'city' => 'Bandung',
        'type' => 'putri',
    ]);

    $kost->roomTypes()->create([
        'name' => 'Kamar Mahal',
        'price_per_month' => 1500000,
        'total_rooms' => 3,
        'available_rooms' => 1,
        'status' => 'aktif',
    ]);
    $kost->roomTypes()->create([
        'name' => 'Kamar Murah',
        'price_per_month' => 950000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'status' => 'aktif',
    ]);
    $kost->roomTypes()->create([
        'name' => 'Kamar Nonaktif',
        'price_per_month' => 500000,
        'total_rooms' => 5,
        'available_rooms' => 5,
        'status' => 'nonaktif',
    ]);

    $kost->photos()->create([
        'category' => 'bangunan',
        'photo_path' => 'kost-photos/utama.jpg',
        'sort_order' => 0,
        'is_primary' => true,
    ]);
    $kost->photos()->create([
        'category' => 'bangunan',
        'photo_path' => 'kost-photos/kedua.jpg',
        'sort_order' => 1,
        'is_primary' => false,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->where('kosts.0.id', $kost->id)
            ->where('kosts.0.name', 'Kost Kartu')
            ->where('kosts.0.city', 'Bandung')
            ->where('kosts.0.type', 'putri')
            ->where('kosts.0.price_from', 950000)
            ->where('kosts.0.available_rooms', 3)
            ->where('kosts.0.photo_url', Storage::disk('public')->url('kost-photos/utama.jpg')));
});

test('a kost without a primary photo has no photo url', function () {
    $owner = landingOwner();

    $kost = landingKost($owner);
    $kost->roomTypes()->create([
        'name' => 'Kamar A',
        'price_per_month' => 850000,
        'total_rooms' => 2,
        'available_rooms' => 0,
        'status' => 'aktif',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->where('kosts.0.photo_url', null));
});

test('a kost card reports whether it is new', function () {
    $owner = landingOwner();

    $fresh = landingKost($owner, ['name' => 'Kost Baru'], now()->subDays(3));
    $fresh->roomTypes()->create([
        'name' => 'Kamar A',
        'price_per_month' => 900000,
        'total_rooms' => 2,
        'available_rooms' => 1,
        'status' => 'aktif',
    ]);

    $old = landingKost($owner, ['name' => 'Kost Lama'], now()->subDays(40));
    $old->roomTypes()->create([
        'name' => 'Kamar B',
        'price_per_month' => 900000,
        'total_rooms' => 2,
        'available_rooms' => 1,
        'status' => 'aktif',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->where('kosts.0.name', 'Kost Baru')
            ->where('kosts.0.is_new', true)
            ->where('kosts.1.name', 'Kost Lama')
            ->where('kosts.1.is_new', false));
});

test('a kost card lists at most four facilities with their icon names', function () {
    $owner = landingOwner();

    $kost = landingKost($owner);
    $kost->roomTypes()->create([
        'name' => 'Kamar A',
        'price_per_month' => 900000,
        'total_rooms' => 2,
        'available_rooms' => 1,
        'status' => 'aktif',
    ]);

    $facilityIds = [];

    foreach (['WiFi' => 'wifi', 'AC' => 'snowflake', 'Kasur' => 'bed', 'TV' => 'tv', 'Laundry' => 'washing-machine'] as $name => $icon) {
        $facilityIds[] = facilityId($name, $icon);
    }

    $kost->facilities()->attach($facilityIds);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->has('kosts.0.facilities', 4)
            ->where('kosts.0.facilities.0.icon', 'snowflake')
            ->where('kosts.0.facilities.0.name', 'AC'));
});

test('the popular cities are the unique cities of the listed kosts', function () {
    $owner = landingOwner();
    $cities = ['Jatinangor', 'Jatinangor', 'Bandung', 'Bogor', 'Jakarta', 'Depok'];

    foreach ($cities as $index => $city) {
        $kost = landingKost(
            $owner,
            ['name' => "Kost Kota {$index}", 'city' => $city],
            now()->subMinutes(20 - $index),
        );
        $kost->roomTypes()->create([
            'name' => 'Kamar A',
            'price_per_month' => 900000,
            'total_rooms' => 2,
            'available_rooms' => 1,
            'status' => 'aktif',
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->has('kosts', 6)
            ->has('cities', 4)
            ->where('cities.0.name', 'Depok')
            ->where('cities.0.kost_count', 1)
            ->where('cities.3.name', 'Bandung')
            ->where('cities.3.photo_url', '/images/landing/city-bandung.webp'));
});

test('a city photo is used only when the matching asset exists', function () {
    $owner = landingOwner();

    foreach (['Bandung', 'Kota Antah Berantah'] as $city) {
        $kost = landingKost($owner, ['name' => "Kost {$city}", 'city' => $city]);
        $kost->roomTypes()->create([
            'name' => 'Kamar A',
            'price_per_month' => 900000,
            'total_rooms' => 2,
            'available_rooms' => 1,
            'status' => 'aktif',
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->where('cities.0.name', 'Bandung')
            ->where('cities.0.photo_url', '/images/landing/city-bandung.webp')
            ->where('cities.1.name', 'Kota Antah Berantah')
            ->where('cities.1.photo_url', null));
});

test('logging out returns the visitor to the landing page as a guest', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing')
            ->where('auth.user', null));
});
