<?php

use App\Models\Kost;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    config(['services.geoapify.key' => null]);
});

/**
 * @return array<string, mixed>
 */
function favoriteDetailProps(
    Kost $kost,
    RoomType $roomType,
    ?User $user = null,
): array {
    $request = $user === null ? test() : test()->actingAs($user);

    /** @var array<string, mixed> $props */
    $props = $request
        ->get(route('kosts.rooms.show', [$kost, $roomType]))
        ->assertOk()
        ->inertiaProps();

    return $props;
}

it('exposes the favorite id of the shown and other room types', function () {
    $customer = favoriteCustomer();
    $kost = favoriteKost(favoriteOwner());
    $current = favoriteRoomType($kost, ['price_per_month' => 800000]);
    $other = favoriteRoomType($kost, ['price_per_month' => 1200000]);

    $favorite = favoriteCreate($customer, $current);

    $this->actingAs($customer)
        ->get(route('kosts.rooms.show', [$kost, $current]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('favorite_id', $favorite->id)
            ->where('otherRoomTypes.0.id', $other->id)
            ->where('otherRoomTypes.0.favorite_id', null)
            ->where('loginRedirect', "/kosts/{$kost->id}/tipe/{$current->id}"));
});

it('marks another room type when the customer saved it', function () {
    $customer = favoriteCustomer();
    $kost = favoriteKost(favoriteOwner());
    $current = favoriteRoomType($kost, ['price_per_month' => 800000]);
    $other = favoriteRoomType($kost, ['price_per_month' => 1200000]);

    $favorite = favoriteCreate($customer, $other);

    $props = favoriteDetailProps($kost, $current, $customer);

    expect($props['favorite_id'])->toBeNull()
        ->and($props['otherRoomTypes'][0]['favorite_id'])->toBe($favorite->id);
});

it('gives guests no favorite id on the detail page', function () {
    $kost = favoriteKost(favoriteOwner());
    $current = favoriteRoomType($kost);
    favoriteRoomType($kost);

    $props = favoriteDetailProps($kost, $current);

    expect($props['favorite_id'])->toBeNull()
        ->and($props['otherRoomTypes'][0]['favorite_id'])->toBeNull();
});

it('loads every favorite on the page with one query', function () {
    $customer = favoriteCustomer();
    $kost = favoriteKost(favoriteOwner());
    $current = favoriteRoomType($kost);

    foreach (range(1, 5) as $index) {
        $roomType = favoriteRoomType($kost, ['price_per_month' => 900000 + $index]);
        favoriteCreate($customer, $roomType);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($customer)
        ->get(route('kosts.rooms.show', [$kost, $current]))
        ->assertOk();

    $favoriteQueries = collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_contains($query['query'], 'from "favorites"'));

    DB::disableQueryLog();

    expect($favoriteQueries)->toHaveCount(1);
});
