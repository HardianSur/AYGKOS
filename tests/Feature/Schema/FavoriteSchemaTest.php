<?php

use App\Models\Favorite;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/../Customer/helpers.php';

it('rejects the same favorite pair twice', function () {
    $customer = favoriteCustomer();
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()));

    favoriteCreate($customer, $roomType);

    expect(fn () => DB::transaction(fn () => favoriteCreate($customer, $roomType)))
        ->toThrow(QueryException::class);
});

it('deletes favorites when the customer is deleted permanently', function () {
    $customer = favoriteCustomer();
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()));

    favoriteCreate($customer, $roomType);

    $customer->forceDelete();

    expect(Favorite::count())->toBe(0);
});

it('deletes favorites when the room type is deleted permanently', function () {
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()));

    favoriteCreate(favoriteCustomer(), $roomType);

    $roomType->forceDelete();

    expect(Favorite::count())->toBe(0);
});

it('stores only created_at and never updated_at', function () {
    $roomType = favoriteRoomType(favoriteKost(favoriteOwner()));

    $favorite = favoriteCreate(favoriteCustomer(), $roomType);

    expect(Schema::hasColumn('favorites', 'updated_at'))->toBeFalse()
        ->and($favorite->fresh()?->created_at)->not->toBeNull();
});
