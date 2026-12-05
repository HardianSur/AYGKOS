<?php

use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

it('exposes the cheapest active room type and favorite id on a landing card', function () {
    $customer = favoriteCustomer();
    $kost = favoriteKost(favoriteOwner(), ['name' => 'Kost Kartu']);
    favoriteRoomType($kost, ['price_per_month' => 1200000]);
    $cheapest = favoriteRoomType($kost, ['price_per_month' => 800000]);
    $favorite = favoriteCreate($customer, $cheapest);

    $this->actingAs($customer)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts', 1)
            ->where('kosts.0.favorite_room_type_id', $cheapest->id)
            ->where('kosts.0.favorite_id', $favorite->id));
});

it('exposes the same favorite props on a search card', function () {
    $customer = favoriteCustomer();
    $kost = favoriteKost(favoriteOwner());
    $cheapest = favoriteRoomType($kost, ['price_per_month' => 800000]);
    favoriteRoomType($kost, ['price_per_month' => 1200000]);
    $favorite = favoriteCreate($customer, $cheapest);

    $this->actingAs($customer)
        ->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts.data', 1)
            ->where('kosts.data.0.favorite_room_type_id', $cheapest->id)
            ->where('kosts.data.0.favorite_id', $favorite->id));
});

it('gives guests no favorite id but still exposes the room type to save', function () {
    $kost = favoriteKost(favoriteOwner());
    $cheapest = favoriteRoomType($kost);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kosts.0.favorite_room_type_id', $cheapest->id)
            ->where('kosts.0.favorite_id', null));
});
