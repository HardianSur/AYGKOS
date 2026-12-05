<?php

use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/**
 * @param  array<string, mixed>  $attributes
 */
function favoriteCustomer(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function favoriteOwner(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', 'pemilik_kost')->value('id'),
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function favoriteKost(User $owner, array $attributes = []): Kost
{
    return Kost::create($attributes + [
        'owner_id' => $owner->id,
        'name' => 'Kost '.fake()->unique()->word(),
        'address' => 'Jl. Contoh No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'campur',
        'status' => 'disetujui',
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function favoriteRoomType(Kost $kost, array $attributes = []): RoomType
{
    return $kost->roomTypes()->create($attributes + [
        'name' => 'Kamar '.fake()->unique()->word(),
        'price_per_month' => 900000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'status' => 'aktif',
    ]);
}

function favoriteCreate(User $user, RoomType $roomType): Favorite
{
    return $user->favorites()->create(['room_type_id' => $roomType->id]);
}

/**
 * @return array<string, mixed>
 */
function favoritePageProps(TestResponse $response): array
{
    $page = json_decode(json_encode($response->viewData('page')), true);

    return is_array($page['props'] ?? null) ? $page['props'] : [];
}
