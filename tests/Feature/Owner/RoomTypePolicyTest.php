<?php

use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * @param  array<string, mixed>  $attributes
 */
function roomTypePolicyUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

function roomTypePolicyOwner(array $attributes = []): User
{
    return roomTypePolicyUser('pemilik_kost', array_merge([
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

function roomTypePolicyKost(User $owner): Kost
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

function roomTypePolicyRoomType(Kost $kost): RoomType
{
    return RoomType::create([
        'kost_id' => $kost->id,
        'name' => 'AC',
        'price_per_month' => 900000,
        'total_rooms' => 4,
        'available_rooms' => 2,
    ]);
}

function roomTypePolicyAllowed(User $user, Kost $kost, RoomType $roomType, string $ability): bool
{
    if ($ability === 'viewAny' || $ability === 'create') {
        return Gate::forUser($user)->allows($ability, [RoomType::class, $kost]);
    }

    return Gate::forUser($user)->allows($ability, $roomType);
}

dataset('room type abilities', [
    'viewAny' => ['viewAny'],
    'create' => ['create'],
    'update' => ['update'],
    'delete' => ['delete'],
    'changeStatus' => ['changeStatus'],
]);

it('allows the verified owner of the kost for every room type ability', function (string $ability) {
    $owner = roomTypePolicyOwner();
    $kost = roomTypePolicyKost($owner);
    $roomType = roomTypePolicyRoomType($kost);

    expect(roomTypePolicyAllowed($owner, $kost, $roomType, $ability))->toBeTrue();
})->with('room type abilities');

it('denies an owner of a different kost', function (string $ability) {
    $owner = roomTypePolicyOwner();
    $other = roomTypePolicyOwner();
    $kost = roomTypePolicyKost($owner);
    $roomType = roomTypePolicyRoomType($kost);

    expect(roomTypePolicyAllowed($other, $kost, $roomType, $ability))->toBeFalse();
})->with('room type abilities');

it('denies a customer', function (string $ability) {
    $owner = roomTypePolicyOwner();
    $customer = roomTypePolicyUser('customer');
    $kost = roomTypePolicyKost($owner);
    $roomType = roomTypePolicyRoomType($kost);

    expect(roomTypePolicyAllowed($customer, $kost, $roomType, $ability))->toBeFalse();
})->with('room type abilities');

it('denies an inactive owner', function (string $ability) {
    $owner = roomTypePolicyOwner(['is_active' => false]);
    $kost = roomTypePolicyKost($owner);
    $roomType = roomTypePolicyRoomType($kost);

    expect(roomTypePolicyAllowed($owner, $kost, $roomType, $ability))->toBeFalse();
})->with('room type abilities');

it('denies an owner who has not verified their identity', function (string $ability) {
    $owner = roomTypePolicyOwner(['whatsapp_verified_at' => null]);
    $kost = roomTypePolicyKost($owner);
    $roomType = roomTypePolicyRoomType($kost);

    expect(roomTypePolicyAllowed($owner, $kost, $roomType, $ability))->toBeFalse();
})->with('room type abilities');
