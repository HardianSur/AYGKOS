<?php

use App\Models\Complaint;
use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Pembuat data bersama untuk tes aduan. Dimuat lewat `require_once`.
 *
 * @param  array<string, mixed>  $attributes
 */
function complaintUser(string $roleName, array $attributes = []): User
{
    $defaults = [
        'role_id' => Role::where('name', $roleName)->value('id'),
    ];

    if ($roleName === 'pemilik_kost') {
        $defaults['whatsapp_number'] = fake()->unique()->numerify('628##########');
        $defaults['whatsapp_verified_at'] = now();
    }

    return User::factory()->create(array_merge($defaults, $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function complaintCustomer(array $attributes = []): User
{
    return complaintUser('customer', $attributes);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function complaintOwner(array $attributes = []): User
{
    return complaintUser('pemilik_kost', $attributes);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function complaintAdmin(array $attributes = []): User
{
    return complaintUser('admin', $attributes);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function complaintKost(User $owner, array $attributes = []): Kost
{
    return Kost::create(array_merge([
        'owner_id' => $owner->id,
        'name' => 'Kost '.Str::random(8),
        'address' => 'Jl. Contoh No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'campur',
        'status' => 'disetujui',
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function complaintRoomType(Kost $kost, array $attributes = []): RoomType
{
    return $kost->roomTypes()->create(array_merge([
        'name' => 'Kamar '.Str::random(8),
        'price_per_month' => 900000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'status' => 'aktif',
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function complaintRow(User $user, array $attributes = []): Complaint
{
    return Complaint::create(array_merge([
        'user_id' => $user->id,
        'category' => 'kendala_sistem',
        'title' => 'Aduan '.Str::random(6),
        'description' => 'Deskripsi aduan untuk pengujian.',
        'status' => 'baru',
    ], $attributes));
}

/**
 * @return array<string, mixed>
 */
function complaintPayload(array $overrides = []): array
{
    return array_merge([
        'category' => 'kendala_sistem',
        'title' => 'Aplikasi tidak dapat dibuka',
        'description' => 'Halaman beranda gagal dimuat sejak pagi.',
    ], $overrides);
}
