<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

/**
 * Nama kost yang muncul untuk satu grup filter, diurutkan agar mudah dibandingkan.
 *
 * @param  array<string, mixed>  $query
 * @return array<int, string>
 */
function searchSortedNames(array $query): array
{
    $names = searchResultNames($query);
    sort($names);

    return $names;
}

test('the price filter uses the cheapest active room type', function () {
    searchListedKost(['name' => 'Kost Lolos'], ['price_per_month' => 700000]);
    searchListedKost(['name' => 'Kost Tengah'], [
        'price_per_month' => 450000,
        'name' => 'Kamar murah',
    ])->roomTypes()->create([
        'name' => 'Kamar mahal',
        'price_per_month' => 1200000,
        'total_rooms' => 2,
        'available_rooms' => 1,
        'status' => 'aktif',
    ]);

    $query = ['harga_min' => 500000, 'harga_max' => 1000000];

    expect(searchSortedNames($query))->toBe(['Kost Lolos']);
});

test('an open price bound limits only the side that is filled', function () {
    searchListedKost(['name' => 'Kost Murah'], ['price_per_month' => 500000]);
    searchListedKost(['name' => 'Kost Mahal'], ['price_per_month' => 3000000]);

    expect(searchSortedNames(['harga_max' => 1000000]))->toBe(['Kost Murah']);
    expect(searchSortedNames(['harga_min' => 1000000]))->toBe(['Kost Mahal']);
});

test('the type filter narrows by kost type', function () {
    searchListedKost(['name' => 'Kost Putri', 'type' => 'putri']);
    searchListedKost(['name' => 'Kost Putra', 'type' => 'putra']);

    expect(searchSortedNames(['tipe' => 'putri']))->toBe(['Kost Putri']);
    expect(searchResultNames())->toHaveCount(2);
});

test('the availability filter drops kosts whose rooms are full', function () {
    searchListedKost(['name' => 'Kost Tersedia'], ['available_rooms' => 1]);
    searchListedKost(['name' => 'Kost Penuh'], ['available_rooms' => 0]);

    // Tanpa filter, kost penuh sudah tersaring oleh scope tampil publik.
    expect(searchSortedNames(['tersedia' => 1]))->toBe(['Kost Tersedia']);
    expect(searchResultNames())->toBe(['Kost Tersedia']);
});

test('the city filter matches the exact city', function () {
    searchListedKost(['name' => 'Kost Bandung', 'city' => 'Bandung']);
    searchListedKost(['name' => 'Kost Jatinangor', 'city' => 'Jatinangor']);

    expect(searchSortedNames(['kota' => 'Bandung']))->toBe(['Kost Bandung']);
});

test('the city filter combines with availability', function () {
    searchListedKost(['name' => 'Kost Bandung Tersedia', 'city' => 'Bandung']);
    searchListedKost(['name' => 'Kost Bandung Penuh', 'city' => 'Bandung'], ['available_rooms' => 0]);

    expect(searchSortedNames(['kota' => 'Bandung', 'tersedia' => 1]))
        ->toBe(['Kost Bandung Tersedia']);
});

test('pagination keeps the city filter', function () {
    foreach (range(1, 13) as $index) {
        searchListedKost(['name' => "Kost Bandung {$index}", 'city' => 'Bandung']);
    }

    $this->get(route('kosts.index', ['kota' => 'Bandung']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('kosts.next_page_url', fn (?string $url): bool => is_string($url)
                && str_contains($url, 'kota=Bandung')));
});

test('two general facilities must both be present', function () {
    $wifi = searchFacility('umum', 'Wifi');
    $parkir = searchFacility('umum', 'Parkir');
    $dapur = searchFacility('umum', 'Dapur');

    $both = searchListedKost(['name' => 'Kost Lengkap']);
    $both->facilities()->attach([$wifi->id, $parkir->id, $dapur->id]);

    $onlyOne = searchListedKost(['name' => 'Kost Setengah']);
    $onlyOne->facilities()->attach([$wifi->id]);

    expect(searchSortedNames(['fasilitas_umum' => [$wifi->id, $parkir->id]]))
        ->toBe(['Kost Lengkap']);
});

test('room facilities match active room types only', function () {
    $ac = searchFacility('kamar', 'AC');

    $active = searchListedKost(['name' => 'Kost Kamar Aktif']);
    $active->roomTypes()->firstOrFail()->facilities()->attach($ac->id);

    // Tipe aktifnya tanpa AC; AC hanya menempel pada tipe nonaktif.
    $inactive = searchListedKost(['name' => 'Kost Kamar Nonaktif']);
    $inactive->roomTypes()->firstOrFail()->delete();
    $nonaktif = searchRoomType($inactive, ['status' => 'nonaktif']);
    $nonaktif->facilities()->attach($ac->id);
    searchRoomType($inactive);

    expect(searchSortedNames(['fasilitas_kamar' => [$ac->id]]))->toBe(['Kost Kamar Aktif']);
});

test('kost rules match at the kost level and room rules at the room level', function () {
    $kostRule = searchRule('kost', 'Jam malam');
    $roomRule = searchRule('kamar', 'Tanpa rokok');

    $matching = searchListedKost(['name' => 'Kost Cocok']);
    $matching->kostRules()->attach($kostRule->id);
    $matching->roomTypes()->firstOrFail()->rules()->attach($roomRule->id);

    searchListedKost(['name' => 'Kost Lain']);

    expect(searchSortedNames(['aturan_kost' => [$kostRule->id]]))->toBe(['Kost Cocok']);
    expect(searchSortedNames(['aturan_kamar' => [$roomRule->id]]))->toBe(['Kost Cocok']);
});

test('room rules on an inactive room type are ignored', function () {
    $roomRule = searchRule('kamar', 'Tanpa rokok');

    $kost = searchListedKost(['name' => 'Kost Biasa']);
    $inactive = searchRoomType($kost, ['status' => 'nonaktif']);
    $inactive->rules()->attach($roomRule->id);

    expect(searchSortedNames(['aturan_kamar' => [$roomRule->id]]))->toBe([]);
});

test('an empty group does not filter anything', function () {
    searchListedKost(['name' => 'Kost A']);
    searchListedKost(['name' => 'Kost B']);

    expect(searchResultNames([
        'fasilitas_umum' => [],
        'fasilitas_kamar' => [],
        'aturan_kost' => [],
        'aturan_kamar' => [],
    ]))->toHaveCount(2);
});

test('different groups combine with AND', function () {
    $wifi = searchFacility('umum', 'Wifi');
    $rule = searchRule('kost', 'Jam malam');

    $both = searchListedKost(['name' => 'Kost Lengkap']);
    $both->facilities()->attach($wifi->id);
    $both->kostRules()->attach($rule->id);

    $wifiOnly = searchListedKost(['name' => 'Kost Wifi']);
    $wifiOnly->facilities()->attach($wifi->id);

    expect(searchSortedNames([
        'fasilitas_umum' => [$wifi->id],
        'aturan_kost' => [$rule->id],
    ]))->toBe(['Kost Lengkap']);
});

test('the query count does not grow with the number of results', function () {
    $small = searchListedKost(['name' => 'Kost Satu'], ['price_per_month' => 500000]);
    $small->facilities()->attach(searchFacility('umum', 'Wifi Satu')->id);

    foreach (range(1, 11) as $index) {
        $kost = searchListedKost(['name' => "Kost Ukur {$index}"]);
        $kost->facilities()->attach(searchFacility('umum', "Wifi Ukur {$index}")->id);
    }

    $count = function (array $query): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        test()->get(route('kosts.index', $query))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        return count($queries);
    };

    // Satu hasil vs dua belas hasil dalam satu halaman: eager-load dan agregat
    // SQL harus membuat jumlah query sama.
    expect($count(['harga_min' => 400000, 'harga_max' => 600000]))
        ->toBe($count([]));
});
