<?php

use App\Services\NearbyPlaces;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    config(['services.geoapify.key' => 'test-key']);
});

/**
 * @param  array<int, array{name: string, distance: int, categories: array<int, string>, lat?: float, lon?: float}>  $places
 * @return array<string, mixed>
 */
function nearbyPayload(array $places): array
{
    return [
        'features' => array_map(fn (array $place): array => [
            'properties' => [
                'name' => $place['name'],
                'distance' => $place['distance'],
                'categories' => $place['categories'],
                'lat' => $place['lat'] ?? SEARCH_BASE_LAT,
                'lon' => $place['lon'] ?? SEARCH_BASE_LNG,
            ],
        ], $places),
    ];
}

test('it returns one nearest place per category, sorted by distance', function () {
    Http::fake([
        'api.geoapify.com/*' => Http::response(nearbyPayload([
            ['name' => 'Supermarket Jauh', 'distance' => 900, 'categories' => ['commercial.supermarket'], 'lat' => -6.94, 'lon' => 107.77],
            ['name' => 'Stasiun', 'distance' => 300, 'categories' => ['public_transport'], 'lat' => -6.935, 'lon' => 107.765],
            ['name' => 'Kampus', 'distance' => 700, 'categories' => ['education.university']],
            ['name' => 'Rumah Sakit', 'distance' => 500, 'categories' => ['healthcare.hospital']],
            ['name' => 'Restoran', 'distance' => 200, 'categories' => ['catering.restaurant']],
        ])),
    ]);

    $places = app(NearbyPlaces::class)->forCoordinates(-6.9333, 107.7667);

    expect(array_column($places, 'name'))->toBe(['Restoran', 'Stasiun', 'Rumah Sakit'])
        ->and(array_column($places, 'distance'))->toBe([200, 300, 500])
        ->and($places[1]['latitude'])->toBe(-6.935)
        ->and($places[1]['longitude'])->toBe(107.765);
});

test('a category keeps only its nearest place', function () {
    Http::fake([
        'api.geoapify.com/*' => Http::response(nearbyPayload([
            ['name' => 'Stasiun Jauh', 'distance' => 800, 'categories' => ['public_transport']],
            ['name' => 'Stasiun Dekat', 'distance' => 250, 'categories' => ['public_transport']],
        ])),
    ]);

    $places = app(NearbyPlaces::class)->forCoordinates(-6.9333, 107.7667);

    expect($places)->toHaveCount(1)
        ->and($places[0]['name'])->toBe('Stasiun Dekat');
});

test('the result is cached per coordinate', function () {
    Http::fake([
        'api.geoapify.com/*' => Http::response(nearbyPayload([
            ['name' => 'Stasiun', 'distance' => 300, 'categories' => ['public_transport']],
        ])),
    ]);

    $service = app(NearbyPlaces::class);
    $service->forCoordinates(-6.9333, 107.7667);
    $service->forCoordinates(-6.9333, 107.7667);

    Http::assertSentCount(1);
});

test('an empty api key returns no places without a request', function () {
    config(['services.geoapify.key' => null]);
    Http::fake();

    expect(app(NearbyPlaces::class)->forCoordinates(-6.9333, 107.7667))->toBe([]);

    Http::assertNothingSent();
});

test('a failing provider response returns no places', function () {
    Http::fake([
        'api.geoapify.com/*' => Http::response(['message' => 'quota'], 429),
    ]);

    expect(app(NearbyPlaces::class)->forCoordinates(-6.9333, 107.7667))->toBe([]);
});

test('a connection failure returns no places', function () {
    Http::fake([
        'api.geoapify.com/*' => fn () => throw new ConnectionException('timeout'),
    ]);

    expect(app(NearbyPlaces::class)->forCoordinates(-6.9333, 107.7667))->toBe([]);
});

test('features that match no whitelisted category are dropped', function () {
    Http::fake([
        'api.geoapify.com/*' => Http::response(nearbyPayload([
            ['name' => 'Toko', 'distance' => 100, 'categories' => ['commercial.clothing']],
            ['name' => 'Kafe', 'distance' => 200, 'categories' => ['catering.cafe']],
        ])),
    ]);

    expect(app(NearbyPlaces::class)->forCoordinates(-6.9333, 107.7667))->toBe([]);
});
