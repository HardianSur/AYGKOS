<?php

use App\Models\Favorite;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

it('shows available, full, and unavailable favorites together', function () {
    $customer = favoriteCustomer();
    $available = favoriteRoomType(favoriteKost(favoriteOwner()));
    $full = favoriteRoomType(favoriteKost(favoriteOwner()), ['available_rooms' => 0]);
    $unavailable = favoriteRoomType(favoriteKost(favoriteOwner()), ['status' => 'nonaktif']);

    favoriteCreate($customer, $available);
    favoriteCreate($customer, $full);
    favoriteCreate($customer, $unavailable);

    $response = $this->actingAs($customer)
        ->get(route('favorites.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/favorites/index')
            ->has('favorites.data', 3));

    $statuses = array_column(favoritePageProps($response)['favorites']['data'], 'status');

    expect($statuses)->toEqualCanonicalizing(['tersedia', 'penuh', 'tidak_tersedia']);
});

it('keeps soft-deleted room types and kosts in the list', function () {
    $customer = favoriteCustomer();
    $kost = favoriteKost(favoriteOwner(), ['name' => 'Kost Lama']);
    $roomType = favoriteRoomType($kost, ['name' => 'Kamar Lama']);

    favoriteCreate($customer, $roomType);
    $roomType->delete();
    $kost->delete();

    $response = $this->actingAs($customer)
        ->get(route('favorites.index'))
        ->assertOk();

    $row = favoritePageProps($response)['favorites']['data'][0];

    expect($row['status'])->toBe('tidak_tersedia')
        ->and($row['room_type_name'])->toBe('Kamar Lama')
        ->and($row['kost_name'])->toBe('Kost Lama');
});

it('removes the favorite row from the list after deletion', function () {
    $customer = favoriteCustomer();
    $favorite = favoriteCreate(
        $customer,
        favoriteRoomType(favoriteKost(favoriteOwner())),
    );

    $this->actingAs($customer)
        ->delete(route('favorites.destroy', $favorite->id))
        ->assertRedirect();

    $this->actingAs($customer)
        ->get(route('favorites.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('favorites.total', 0)
            ->has('favorites.data', 0));

    expect(Favorite::count())->toBe(0);
});

it('does not add queries for each favorite row', function () {
    $customer = favoriteCustomer();
    favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));

    $this->actingAs($customer);
    // Pemanasan: relasi peran pengguna dimuat sekali oleh middleware.
    $this->get(route('favorites.index'))->assertOk();

    DB::enableQueryLog();

    $this->get(route('favorites.index'))->assertOk();
    $oneRow = count(DB::getQueryLog());

    DB::flushQueryLog();
    favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));
    favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));

    DB::flushQueryLog();
    $this->get(route('favorites.index'))->assertOk();
    $threeRows = count(DB::getQueryLog());

    DB::disableQueryLog();

    expect($threeRows)->toBe($oneRow);
});

it('filters favorites by kost type', function () {
    $customer = favoriteCustomer();
    $putra = favoriteCreate(
        $customer,
        favoriteRoomType(favoriteKost(favoriteOwner(), ['type' => 'putra'])),
    );
    favoriteCreate(
        $customer,
        favoriteRoomType(favoriteKost(favoriteOwner(), ['type' => 'putri'])),
    );

    $response = $this->actingAs($customer)
        ->get(route('favorites.index', ['tipe' => 'putra']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.tipe', 'putra')
            ->has('favorites.data', 1));

    expect(favoritePageProps($response)['favorites']['data'][0]['id'])
        ->toBe($putra->id);
});

it('shows the newest favorite first', function () {
    $customer = favoriteCustomer();
    $older = favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));

    $older->forceFill(['created_at' => now()->subDay()])->save();

    $newerRoomType = favoriteRoomType(favoriteKost(favoriteOwner()), ['name' => 'Kamar Terbaru']);
    favoriteCreate($customer, $newerRoomType);

    $this->actingAs($customer)
        ->get(route('favorites.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('favorites.data.0.room_type_name', 'Kamar Terbaru'));
});
