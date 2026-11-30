<?php

use App\Models\Role;
use App\Models\User;

require_once __DIR__.'/helpers.php';

test('a kost waiting for verification is hidden', function () {
    $owner = searchOwner();
    searchListedKost(['name' => 'Kost Tampil'], owner: $owner);
    searchListedKost(['name' => 'Kost Menunggu', 'status' => 'menunggu_verifikasi'], owner: $owner);
    searchListedKost(['name' => 'Kost Ditolak', 'status' => 'ditolak'], owner: $owner);

    expect(searchResultNames())->toBe(['Kost Tampil']);
});

test('a kost owned by an inactive account is hidden', function () {
    searchListedKost(['name' => 'Kost Aktif']);
    searchListedKost(['name' => 'Kost Nonaktif'], owner: searchOwner(active: false));

    expect(searchResultNames())->toBe(['Kost Aktif']);
});

test('a kost without an active room type is hidden', function () {
    $owner = searchOwner();
    searchListedKost(['name' => 'Kost Bertipe'], owner: $owner);

    $withoutActive = searchKost($owner, ['name' => 'Kost Tanpa Tipe Aktif']);
    searchRoomType($withoutActive, ['status' => 'nonaktif']);

    expect(searchResultNames())->toBe(['Kost Bertipe']);
});

test('a kost whose active room types are all full is hidden', function () {
    $owner = searchOwner();
    searchListedKost(['name' => 'Kost Tersedia'], owner: $owner);

    $full = searchKost($owner, ['name' => 'Kost Penuh']);
    searchRoomType($full, ['available_rooms' => 0]);

    expect(searchResultNames())->toBe(['Kost Tersedia']);
});

test('a soft-deleted kost is hidden', function () {
    searchListedKost(['name' => 'Kost Hidup']);
    searchListedKost(['name' => 'Kost Dihapus'])->delete();

    expect(searchResultNames())->toBe(['Kost Hidup']);
});

test('soft-deleted room types do not count towards visibility', function () {
    $owner = searchOwner();
    searchListedKost(['name' => 'Kost Hidup'], owner: $owner);

    $removed = searchKost($owner, ['name' => 'Kost Kamar Terhapus']);
    searchRoomType($removed)->delete();

    expect(searchResultNames())->toBe(['Kost Hidup']);
});

test('inactive room types do not feed the displayed price and room count', function () {
    $kost = searchListedKost(
        ['name' => 'Kost Dua Tipe'],
        ['price_per_month' => 800000, 'available_rooms' => 2],
    );

    searchRoomType($kost, [
        'status' => 'nonaktif',
        'price_per_month' => 600000,
        'total_rooms' => 5,
        'available_rooms' => 5,
    ]);

    $this->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('kosts.data', 1)
            ->where('kosts.data.0.price_from', 800000)
            ->where('kosts.data.0.available_rooms', 2));
});

test('every role can open the search page without a redirect', function (string $role) {
    $user = User::factory()->create([
        'role_id' => Role::where('name', $role)->value('id'),
        'whatsapp_number' => fake()->unique()->numerify('62812#######'),
        'whatsapp_verified_at' => now(),
    ]);

    searchListedKost(['name' => 'Kost Tampil']);

    $this->actingAs($user)
        ->get(route('kosts.index'))
        ->assertOk();
})->with(['customer', 'pemilik_kost', 'admin']);

test('a guest can open the search page', function () {
    searchListedKost(['name' => 'Kost Tampil']);

    $this->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('auth.user', null)
            ->has('kosts.data', 1));
});
