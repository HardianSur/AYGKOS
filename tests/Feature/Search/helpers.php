<?php

/**
 * Helper bersama untuk tes halaman pencarian. Dimuat lewat `require_once`
 * dari tiap berkas tes agar tidak menduplikasi pembuat data.
 */

use App\Models\Facility;
use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\Rule;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Koordinat dasar Jatinangor yang dipakai seluruh tes pencarian.
 */
const SEARCH_BASE_LAT = -6.9333;

const SEARCH_BASE_LNG = 107.7667;

/**
 * Satu derajat lintang dalam kilometer, diturunkan dari radius bumi yang
 * dipakai Haversine.
 */
const SEARCH_KM_PER_DEGREE = 6371 * M_PI / 180;

function searchOwner(bool $active = true): User
{
    $owner = User::factory()->create([
        'role_id' => Role::where('name', 'pemilik_kost')->value('id'),
        'whatsapp_number' => fake()->unique()->numerify('62812#######'),
        'whatsapp_verified_at' => now(),
    ]);

    if (! $active) {
        $owner->forceFill(['is_active' => false])->save();
    }

    return $owner;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function searchKost(User $owner, array $attributes = []): Kost
{
    return Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost '.Str::random(8),
        'address' => 'Jl. Contoh No. 1',
        'city' => 'Jatinangor',
        'latitude' => SEARCH_BASE_LAT,
        'longitude' => SEARCH_BASE_LNG,
        'type' => 'campur',
        'status' => 'disetujui',
        ...$attributes,
    ]);
}

/**
 * Kost siap tampil: disetujui, owner aktif, satu tipe kamar aktif tersedia.
 *
 * @param  array<string, mixed>  $kostAttributes
 * @param  array<string, mixed>  $roomTypeAttributes
 */
function searchListedKost(
    array $kostAttributes = [],
    array $roomTypeAttributes = [],
    ?User $owner = null,
): Kost {
    $kost = searchKost($owner ?? searchOwner(), $kostAttributes);
    searchRoomType($kost, $roomTypeAttributes);

    return $kost;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function searchRoomType(Kost $kost, array $attributes = []): RoomType
{
    return $kost->roomTypes()->create([
        'name' => 'Kamar '.Str::random(8),
        'price_per_month' => 900000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'status' => 'aktif',
        ...$attributes,
    ]);
}

function searchFacility(string $scope, string $name): Facility
{
    return Facility::firstOrCreate(
        ['name' => $name],
        ['scope' => $scope, 'icon' => 'building-2'],
    );
}

function searchRule(string $scope, string $name): Rule
{
    return Rule::firstOrCreate(['name' => $name], ['scope' => $scope]);
}

/**
 * Nama kost pada satu halaman hasil, berurutan.
 *
 * @param  array<string, mixed>  $query
 * @return array<int, string>
 */
function searchResultNames(array $query = []): array
{
    /** @var array{kosts: array{data: array<int, array{name: string}>}} $props */
    $props = test()->get(route('kosts.index', $query))->assertOk()->inertiaProps();

    return array_column($props['kosts']['data'], 'name');
}

/**
 * Paksa `created_at` sebuah kost agar urutan `terbaru` dapat diuji.
 */
function searchCreatedAt(Kost $kost, CarbonInterface $at): Kost
{
    $kost->forceFill(['created_at' => $at])->save();

    return $kost;
}
