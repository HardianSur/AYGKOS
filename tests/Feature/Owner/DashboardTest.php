<?php

use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeDashboardOwner(array $attributes = []): User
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
function makeDashboardKost(User $owner, array $attributes = []): Kost
{
    return Kost::create(array_merge([
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Melati No. 1',
        'city' => 'Kota Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
        'status' => 'disetujui',
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function makeDashboardRoomType(Kost $kost, array $attributes = []): RoomType
{
    return RoomType::create(array_merge([
        'kost_id' => $kost->id,
        'name' => 'Standard',
        'price_per_month' => 1000000,
        'total_rooms' => 10,
        'available_rooms' => 7,
        'status' => 'aktif',
    ], $attributes));
}

test('the dashboard counts each owned kost status and active rooms at approved kosts', function () {
    $owner = makeDashboardOwner();
    $approved = makeDashboardKost($owner, ['name' => 'Kost Melati']);
    makeDashboardRoomType($approved, ['name' => 'Deluxe', 'total_rooms' => 10, 'available_rooms' => 7]);
    makeDashboardRoomType($approved, ['name' => 'Standard', 'total_rooms' => 4, 'available_rooms' => 1]);
    $anotherApproved = makeDashboardKost($owner, ['name' => 'Kost Anggrek']);
    makeDashboardRoomType($anotherApproved, [
        'name' => 'Single',
        'total_rooms' => 2,
        'available_rooms' => 2,
    ]);

    makeDashboardKost($owner, ['name' => 'Kost Menunggu', 'status' => 'menunggu_verifikasi']);
    makeDashboardKost($owner, ['name' => 'Kost Ditolak', 'status' => 'ditolak']);

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/dashboard')
            ->where('statusCounts.0', ['status' => 'menunggu_verifikasi', 'count' => 1])
            ->where('statusCounts.1', ['status' => 'disetujui', 'count' => 2])
            ->where('statusCounts.2', ['status' => 'ditolak', 'count' => 1])
            ->where('statusCounts.3', ['status' => 'ditangguhkan', 'count' => 0])
            ->where('statusCounts.4', ['status' => 'nonaktif', 'count' => 0])
            ->where('roomTotals', ['total' => 16, 'available' => 10, 'occupied' => 6])
            ->has('occupancy', 3)
            ->where('occupancy.0.kost_name', 'Kost Anggrek')
            ->where('occupancy.0.room_type_name', 'Single')
            ->where('occupancy.1.room_type_name', 'Deluxe')
            ->where('occupancy.1.occupied', 3)
            ->where('occupancy.1.occupancy_pct', 30)
            ->where('occupancy.2.room_type_name', 'Standard')
            ->where('occupancy.2.occupancy_pct', 75)
        );
});

test('the dashboard excludes other owners, unapproved kosts, inactive and deleted room types, and deleted kosts', function () {
    $owner = makeDashboardOwner();
    $otherOwner = makeDashboardOwner();

    $approved = makeDashboardKost($owner);
    makeDashboardRoomType($approved);

    $waiting = makeDashboardKost($owner, ['status' => 'menunggu_verifikasi']);
    makeDashboardRoomType($waiting, ['available_rooms' => 5]);

    $rejected = makeDashboardKost($owner, ['status' => 'ditolak']);
    makeDashboardRoomType($rejected, ['available_rooms' => 5]);

    makeDashboardRoomType($approved, ['name' => 'Nonaktif', 'status' => 'nonaktif']);
    makeDashboardRoomType($approved, ['name' => 'Terhapus'])->delete();

    $otherKost = makeDashboardKost($otherOwner, ['name' => 'Kost Orang Lain']);
    makeDashboardRoomType($otherKost, ['available_rooms' => 0]);

    makeDashboardKost($owner, ['name' => 'Kost Terhapus'])->delete();

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('statusCounts.0.count', 1)
            ->where('statusCounts.1.count', 1)
            ->where('statusCounts.2.count', 1)
            ->has('occupancy', 1)
            ->where('roomTotals', ['total' => 10, 'available' => 7, 'occupied' => 3])
        );
});

test('an owner without kosts sees zero statuses and empty room totals', function () {
    $owner = makeDashboardOwner();

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('statusCounts', 5)
            ->where('statusCounts.0.count', 0)
            ->where('statusCounts.1.count', 0)
            ->where('statusCounts.2.count', 0)
            ->where('statusCounts.3.count', 0)
            ->where('statusCounts.4.count', 0)
            ->where('roomTotals', ['total' => 0, 'available' => 0, 'occupied' => 0])
            ->has('occupancy', 0)
        );
});

test('customers and inactive owners cannot open the owner dashboard', function () {
    $customer = User::factory()->create([
        'role_id' => Role::where('name', 'customer')->value('id'),
    ]);
    $inactiveOwner = makeDashboardOwner(['is_active' => false]);

    $this->actingAs($customer)->get(route('owner.dashboard'))->assertForbidden();
    $this->actingAs($inactiveOwner)->get(route('owner.dashboard'))->assertForbidden();
});
