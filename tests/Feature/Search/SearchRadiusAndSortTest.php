<?php

require_once __DIR__.'/helpers.php';

/**
 * Geser koordinat dasar sejauh `$km` ke utara.
 */
function searchNorth(float $km): float
{
    return SEARCH_BASE_LAT + $km / SEARCH_KM_PER_DEGREE;
}

/**
 * Geser koordinat dasar sejauh `$km` ke timur.
 */
function searchEast(float $km): float
{
    return SEARCH_BASE_LNG + $km / (SEARCH_KM_PER_DEGREE * cos(deg2rad(SEARCH_BASE_LAT)));
}

function searchQuery(array $extra = []): array
{
    return [
        'lat' => SEARCH_BASE_LAT,
        'lng' => SEARCH_BASE_LNG,
        ...$extra,
    ];
}

test('a kost inside the radius is listed', function () {
    searchListedKost(['name' => 'Kost Dekat', 'latitude' => searchNorth(9.9)]);

    expect(searchResultNames(searchQuery(['radius' => 10])))->toBe(['Kost Dekat']);
});

test('a kost beyond the radius is excluded', function () {
    searchListedKost(['name' => 'Kost Dekat', 'latitude' => searchNorth(2)]);
    searchListedKost(['name' => 'Kost Jauh', 'latitude' => searchNorth(10.5)]);

    expect(searchResultNames(searchQuery(['radius' => 10])))->toBe(['Kost Dekat']);
});

test('the default radius is one kilometer', function () {
    searchListedKost(['name' => 'Kost Dekat', 'latitude' => searchNorth(0.8)]);
    searchListedKost(['name' => 'Kost Jauh', 'latitude' => searchNorth(1.2)]);

    expect(searchResultNames(searchQuery()))->toBe(['Kost Dekat']);
});

test('a wider radius option includes farther kosts', function (int $radius, array $expected) {
    searchListedKost(['name' => 'Kost 800 m', 'latitude' => searchNorth(0.8)]);
    searchListedKost(['name' => 'Kost 1,5 km', 'latitude' => searchNorth(1.5)]);
    searchListedKost(['name' => 'Kost 4 km', 'latitude' => searchNorth(4)]);
    searchListedKost(['name' => 'Kost 8 km', 'latitude' => searchNorth(8)]);

    expect(searchResultNames(searchQuery(['radius' => $radius, 'urut' => 'terdekat'])))
        ->toBe($expected);
})->with([
    'dua kilometer' => [2, ['Kost 800 m', 'Kost 1,5 km']],
    'lima kilometer' => [5, ['Kost 800 m', 'Kost 1,5 km', 'Kost 4 km']],
    'sepuluh kilometer' => [10, ['Kost 800 m', 'Kost 1,5 km', 'Kost 4 km', 'Kost 8 km']],
]);

test('a kost on the bounding box corner is excluded by the haversine distance', function () {
    // Sudut bounding box berada di dalam batas kasar tetapi jarak sebenarnya
    // sekitar 14 km, jadi hanya syarat Haversine yang menyaringnya.
    $corner = searchKost(searchOwner(), [
        'name' => 'Kost Sudut',
        'latitude' => searchNorth(9.9),
        'longitude' => searchEast(9.9),
    ]);
    searchRoomType($corner);

    expect(searchResultNames(searchQuery(['radius' => 10])))->toBe([]);
});

test('no location means no radius filtering', function () {
    searchListedKost(['name' => 'Kost Dekat', 'latitude' => searchNorth(1)]);
    searchListedKost(['name' => 'Kost Jauh', 'latitude' => searchNorth(500)]);

    expect(searchResultNames())->toHaveCount(2);
});

test('the default order without a location is newest first', function () {
    searchCreatedAt(searchListedKost(['name' => 'Kost Lama']), now()->subDays(3));
    searchCreatedAt(searchListedKost(['name' => 'Kost Baru']), now()->subDay());

    expect(searchResultNames())->toBe(['Kost Baru', 'Kost Lama']);
});

test('the default order with a location is nearest first', function () {
    searchListedKost(['name' => 'Kost Jauh', 'latitude' => searchNorth(8)]);
    searchListedKost(['name' => 'Kost Dekat', 'latitude' => searchNorth(1)]);

    expect(searchResultNames(searchQuery(['radius' => 10])))->toBe(['Kost Dekat', 'Kost Jauh']);
});

test('termurah and termahal follow the starting price', function (string $sort, array $expected) {
    searchListedKost(['name' => 'Kost Sedang'], ['price_per_month' => 900000]);
    searchListedKost(['name' => 'Kost Murah'], ['price_per_month' => 500000]);
    searchListedKost(['name' => 'Kost Mahal'], ['price_per_month' => 2000000]);

    expect(searchResultNames(['urut' => $sort]))->toBe($expected);
})->with([
    'termurah' => ['termurah', ['Kost Murah', 'Kost Sedang', 'Kost Mahal']],
    'termahal' => ['termahal', ['Kost Mahal', 'Kost Sedang', 'Kost Murah']],
]);

test('termurah respects the radius when a location is given', function () {
    searchListedKost(['name' => 'Kost Dekat'], ['price_per_month' => 900000]);
    searchListedKost(
        ['name' => 'Kost Jauh Murah', 'latitude' => searchNorth(50)],
        ['price_per_month' => 400000],
    );

    expect(searchResultNames(searchQuery(['urut' => 'termurah', 'radius' => 10])))->toBe(['Kost Dekat']);
});

test('terdekat is ignored without a location', function () {
    searchCreatedAt(searchListedKost(['name' => 'Kost Lama']), now()->subDays(3));
    searchCreatedAt(searchListedKost(['name' => 'Kost Baru']), now()->subDay());

    expect(searchResultNames(['urut' => 'terdekat']))->toBe(['Kost Baru', 'Kost Lama']);
});

test('the map shows every matching kost, not only the page', function () {
    foreach (range(1, 30) as $index) {
        searchListedKost(['name' => "Kost {$index}"]);
    }

    $this->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('kosts.data', 12)
            ->has('markers', 30)
            ->where('markersTruncated', false)
            ->where('kosts.total', 30));
});

test('the map stops at 200 markers and says so', function () {
    foreach (range(1, 201) as $index) {
        searchListedKost(['name' => "Kost {$index}"]);
    }

    $this->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('markers', 200)
            ->where('markersTruncated', true));
});

test('each marker carries the summary the map panel needs', function () {
    $kost = searchListedKost(['name' => 'Kost Peta'], ['price_per_month' => 750000]);
    $roomType = $kost->roomTypes()->firstOrFail();

    $this->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('markers.0.name', 'Kost Peta')
            ->where('markers.0.price_from', 750000)
            ->has('markers.0.id')
            ->has('markers.0.latitude')
            ->has('markers.0.longitude')
            ->where('markers.0.url', route('kosts.rooms.show', [$kost, $roomType])));
});

test('each card carries rules and distance for the result card', function () {
    $kost = searchListedKost([
        'name' => 'Kost Kartu',
        'latitude' => searchNorth(1.2),
    ]);

    $rule = searchRule('kost', 'Akses 24 jam');
    $kost->kostRules()->attach($rule->id);

    foreach (range(1, 5) as $index) {
        $kost->facilities()->attach(searchFacility('umum', "Fasilitas {$index}")->id);
    }

    $this->get(route('kosts.index', searchQuery(['radius' => 10])))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('kosts.data.0.distance_label', '1,2 km dari lokasi')
            ->where('kosts.data.0.rules.0.name', 'Akses 24 jam')
            ->where('kosts.data.0.rules_count', 1)
            ->where('kosts.data.0.facilities_count', 5)
            ->has('kosts.data.0.facilities', 4));
});

test('the second page keeps the filters in its links', function () {
    foreach (range(1, 13) as $index) {
        searchListedKost(['name' => "Kost {$index}"], ['price_per_month' => 800000]);
    }

    $this->get(route('kosts.index', ['harga_min' => 700000, 'harga_max' => 900000, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('kosts.data', 1)
            ->where('kosts.current_page', 2)
            ->where('filters.harga_min', 700000));
});

test('the radius is kept in the pagination links', function () {
    foreach (range(1, 13) as $index) {
        searchListedKost(['name' => "Kost {$index}"], ['price_per_month' => 800000]);
    }

    $this->get(route('kosts.index', searchQuery(['radius' => 10, 'page' => 2])))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('kosts.current_page', 2)
            ->where('filters.radius', 10)
            ->where('kosts.prev_page_url', fn (string $url): bool => str_contains($url, 'radius=10')));
});
