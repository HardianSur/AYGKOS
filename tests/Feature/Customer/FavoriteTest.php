<?php

use App\Models\Favorite;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

it('redirects guests to login before any favorite action', function () {
    $favorite = favoriteCreate(
        favoriteCustomer(),
        favoriteRoomType(favoriteKost(favoriteOwner())),
    );
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()));

    $this->get(route('favorites.index'))->assertRedirect(route('login'));
    $this->post(route('favorites.store', $roomType->id))->assertRedirect(route('login'));
    $this->delete(route('favorites.destroy', $favorite->id))->assertRedirect(route('login'));
    $this->delete(route('favorites.destroyAll'), ['ids' => [$favorite->id]])
        ->assertRedirect(route('login'));

    expect(Favorite::count())->toBe(1);
});

it('refuses the favorite routes for roles other than customer', function (string $role) {
    $customer = favoriteCustomer();
    $favorite = favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()));
    $user = User::factory()->create([
        'role_id' => Role::where('name', $role)->value('id'),
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ]);

    $this->actingAs($user)->get(route('favorites.index'))->assertForbidden();
    $this->actingAs($user)->post(route('favorites.store', $roomType->id))->assertForbidden();
    $this->actingAs($user)->delete(route('favorites.destroy', $favorite->id))->assertForbidden();
    $this->actingAs($user)
        ->delete(route('favorites.destroyAll'), ['ids' => [$favorite->id]])
        ->assertForbidden();

    expect(Favorite::count())->toBe(1);
})->with(['pemilik_kost', 'admin']);

it('stores a favorite for a room type that shows on the detail page', function () {
    $customer = favoriteCustomer();
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()));

    $this->actingAs($customer)
        ->post(route('favorites.store', $roomType->id))
        ->assertRedirect();

    expect(Favorite::where('user_id', $customer->id)->where('room_type_id', $roomType->id)->count())->toBe(1);
});

it('accepts a full room type as long as it shows on the detail page', function () {
    $customer = favoriteCustomer();
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()), ['available_rooms' => 0]);

    $this->actingAs($customer)
        ->post(route('favorites.store', $roomType->id))
        ->assertRedirect();

    expect(Favorite::count())->toBe(1);
});

it('stores the same favorite only once', function () {
    $customer = favoriteCustomer();
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()));

    $this->actingAs($customer)->post(route('favorites.store', $roomType->id));
    $this->actingAs($customer)->post(route('favorites.store', $roomType->id));

    expect(Favorite::count())->toBe(1);
});

it('rejects a room type that does not show on the detail page', function (
    string $roomTypeStatus,
    string $kostStatus,
    bool $ownerActive,
    bool $deleteRoomType,
    bool $deleteKost,
) {
    $owner = favoriteOwner();

    if (! $ownerActive) {
        $owner->forceFill(['is_active' => false])->save();
    }

    $kost = favoriteKost($owner, ['status' => $kostStatus]);
    $roomType = favoriteRoomType($kost, ['status' => $roomTypeStatus]);

    if ($deleteRoomType) {
        $roomType->delete();
    }

    if ($deleteKost) {
        $kost->delete();
    }

    $this->actingAs(favoriteCustomer())
        ->post(route('favorites.store', $roomType->id))
        ->assertNotFound();

    expect(Favorite::count())->toBe(0);
})->with([
    'room type inactive' => ['nonaktif', 'disetujui', true, false, false],
    'kost waiting' => ['aktif', 'menunggu_verifikasi', true, false, false],
    'kost suspended' => ['aktif', 'ditangguhkan', true, false, false],
    'owner inactive' => ['aktif', 'disetujui', false, false, false],
    'room type deleted' => ['aktif', 'disetujui', true, true, false],
    'kost deleted' => ['aktif', 'disetujui', true, false, true],
]);

it('refuses to remove another customer favorite', function () {
    $owner = favoriteCustomer();
    $other = favoriteCustomer();
    $favorite = favoriteCreate($owner, favoriteRoomType(favoriteKost(favoriteOwner())));

    $this->actingAs($other)
        ->delete(route('favorites.destroy', $favorite->id))
        ->assertForbidden();

    expect(Favorite::whereKey($favorite->id)->exists())->toBeTrue();
});

it('removes a favorite whose room type and kost are no longer available', function () {
    $customer = favoriteCustomer();
    $kost = favoriteKost(favoriteOwner());
    $roomType = favoriteRoomType($kost);
    $favorite = favoriteCreate($customer, $roomType);

    $roomType->delete();
    $kost->delete();

    $this->actingAs($customer)
        ->delete(route('favorites.destroy', $favorite->id))
        ->assertRedirect();

    expect(Favorite::whereKey($favorite->id)->exists())->toBeFalse();
});

it('computes the availability status from the room type, kost, and owner', function (
    string $expected,
    array $roomTypeAttributes,
    array $kostAttributes,
    bool $ownerActive,
    ?string $delete,
) {
    $owner = favoriteOwner();

    if (! $ownerActive) {
        $owner->forceFill(['is_active' => false])->save();
    }

    $kost = favoriteKost($owner, $kostAttributes);
    $roomType = favoriteRoomType($kost, $roomTypeAttributes);
    $favorite = favoriteCreate(favoriteCustomer(), $roomType);

    if ($delete !== null) {
        $delete === 'room_type' ? $roomType->delete() : $kost->delete();
    }

    expect($favorite->refresh()->availabilityStatus())->toBe($expected);
})->with([
    'available' => ['tersedia', [], [], true, null],
    'full' => ['penuh', ['available_rooms' => 0], [], true, null],
    'room type inactive' => ['tidak_tersedia', ['status' => 'nonaktif'], [], true, null],
    'room type deleted' => ['tidak_tersedia', [], [], true, 'room_type'],
    'kost waiting' => ['tidak_tersedia', [], ['status' => 'menunggu_verifikasi'], true, null],
    'kost suspended' => ['tidak_tersedia', [], ['status' => 'ditangguhkan'], true, null],
    'kost deleted' => ['tidak_tersedia', [], [], true, 'kost'],
    'owner inactive' => ['tidak_tersedia', [], [], false, null],
]);

it('deletes the row permanently when the customer removes a favorite', function () {
    $customer = favoriteCustomer();
    $favorite = favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));

    $this->actingAs($customer)->delete(route('favorites.destroy', $favorite->id));

    expect(DB::table('favorites')->where('id', $favorite->id)->exists())->toBeFalse();
});

it('removes only the selected favorites in one request', function () {
    $customer = favoriteCustomer();
    $first = favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));
    $second = favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));
    $kept = favoriteCreate($customer, favoriteRoomType(favoriteKost(favoriteOwner())));
    $otherCustomerFavorite = favoriteCreate(
        favoriteCustomer(),
        favoriteRoomType(favoriteKost(favoriteOwner())),
    );

    $this->actingAs($customer)
        ->delete(route('favorites.destroyAll'), [
            'ids' => [$first->id, $second->id, $otherCustomerFavorite->id],
        ])
        ->assertRedirect();

    expect(Favorite::whereKey($first->id)->exists())->toBeFalse()
        ->and(Favorite::whereKey($second->id)->exists())->toBeFalse()
        ->and(Favorite::whereKey($kept->id)->exists())->toBeTrue()
        ->and(Favorite::whereKey($otherCustomerFavorite->id)->exists())->toBeTrue();
});

it('exposes a normalized WhatsApp link for the owner', function () {
    $owner = favoriteOwner(['whatsapp_number' => '0812-3456-7890']);
    $customer = favoriteCustomer();
    $roomType = favoriteRoomType(favoriteKost($owner), ['name' => 'Kamar Melati']);
    favoriteCreate($customer, $roomType);

    $response = $this->actingAs($customer)->get(route('favorites.index'))->assertOk();
    $url = favoritePageProps($response)['favorites']['data'][0]['whatsapp_url'];

    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith('https://wa.me/6281234567890?text=')
        ->and($query['text'])->toContain('Kamar Melati');
});
