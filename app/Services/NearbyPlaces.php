<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class NearbyPlaces
{
    /**
     * Kategori Geoapify yang ditampilkan, satu tempat terdekat per kategori.
     *
     * @var array<int, string>
     */
    private const CATEGORIES = [
        'public_transport',
        'commercial.supermarket',
        'healthcare.hospital',
        'catering.restaurant',
        'education.university',
    ];

    private const RADIUS_METERS = 1000;

    private const CACHE_DAYS = 7;

    private const LIMIT = 3;

    /**
     * Tempat terdekat dari satu koordinat, maksimal tiga, di-cache per titik.
     *
     * @return array<int, array{name: string, category: string, distance: int, latitude: float, longitude: float}>
     */
    public function forCoordinates(float $latitude, float $longitude): array
    {
        $key = sprintf('nearby:v2:%s:%s', $latitude, $longitude);

        return Cache::remember(
            $key,
            now()->addDays(self::CACHE_DAYS),
            fn (): array => $this->fetch($latitude, $longitude),
        );
    }

    /**
     * Satu permintaan Places; kegagalan apa pun menjadi koleksi kosong.
     *
     * @return array<int, array{name: string, category: string, distance: int, latitude: float, longitude: float}>
     */
    private function fetch(float $latitude, float $longitude): array
    {
        $apiKey = config('services.geoapify.key');

        if (! is_string($apiKey) || $apiKey === '') {
            return [];
        }

        try {
            $response = Http::timeout(3)
                ->retry(1, 200)
                ->get('https://api.geoapify.com/v2/places', [
                    'categories' => implode(',', self::CATEGORIES),
                    'filter' => sprintf('circle:%s,%s,%d', $longitude, $latitude, self::RADIUS_METERS),
                    'bias' => sprintf('proximity:%s,%s', $longitude, $latitude),
                    'limit' => 40,
                    'apiKey' => $apiKey,
                ]);
        } catch (Throwable) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $features = $response->json('features');

        return is_array($features) ? $this->nearest($features) : [];
    }

    /**
     * Ambil satu tempat terdekat per kategori lalu potong menjadi tiga.
     *
     * @param  array<int|string, mixed>  $features
     * @return array<int, array{name: string, category: string, distance: int, latitude: float, longitude: float}>
     */
    private function nearest(array $features): array
    {
        /** @var array<string, array{name: string, category: string, distance: int, latitude: float, longitude: float}> $best */
        $best = [];

        foreach ($features as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $properties = $feature['properties'] ?? null;

            if (! is_array($properties)) {
                continue;
            }

            $name = $properties['name'] ?? null;
            $distance = $properties['distance'] ?? null;
            $categories = $properties['categories'] ?? null;
            $latitude = $properties['lat'] ?? null;
            $longitude = $properties['lon'] ?? null;

            if (! is_numeric($latitude) || ! is_numeric($longitude)) {
                $coordinates = $feature['geometry']['coordinates'] ?? null;

                if (! is_array($coordinates) || count($coordinates) < 2
                    || ! is_numeric($coordinates[0]) || ! is_numeric($coordinates[1])) {
                    continue;
                }

                $longitude = $coordinates[0];
                $latitude = $coordinates[1];
            }

            if (! is_string($name) || $name === '' || ! is_numeric($distance)) {
                continue;
            }

            if (! is_array($categories)) {
                continue;
            }

            $category = null;

            foreach (self::CATEGORIES as $candidate) {
                if (in_array($candidate, $categories, true)) {
                    $category = $candidate;

                    break;
                }
            }

            if ($category === null) {
                continue;
            }

            $distance = (int) round((float) $distance);

            if (isset($best[$category]) && $best[$category]['distance'] <= $distance) {
                continue;
            }

            $best[$category] = [
                'name' => $name,
                'category' => $category,
                'distance' => $distance,
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
            ];
        }

        $places = array_values($best);

        usort($places, fn (array $a, array $b): int => $a['distance'] <=> $b['distance']);

        return array_slice($places, 0, self::LIMIT);
    }
}
