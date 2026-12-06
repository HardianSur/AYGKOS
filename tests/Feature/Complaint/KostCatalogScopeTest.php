<?php

use App\Models\Kost;

require_once __DIR__.'/helpers.php';

test('a full kost stays in the complaint catalog but leaves public search', function () {
    $owner = complaintOwner();
    $full = complaintKost($owner, ['name' => 'Kost Penuh']);
    complaintRoomType($full, ['available_rooms' => 0]);

    expect(Kost::query()->tampilKatalog()->count())->toBe(1)
        ->and(Kost::query()->tampilPublik()->count())->toBe(0);
});

test('the complaint catalog requires an approved kost with an active owner', function () {
    $active = complaintOwner();
    $inactive = complaintOwner(['is_active' => false]);

    $approved = complaintKost($active, ['name' => 'Kost Disetujui']);
    complaintRoomType($approved, ['available_rooms' => 0]);

    complaintKost($active, ['name' => 'Kost Menunggu', 'status' => 'menunggu_verifikasi']);
    complaintKost($inactive, ['name' => 'Kost Pemilik Nonaktif']);

    $names = Kost::query()->tampilKatalog()->orderBy('name')->pluck('name')->all();

    expect($names)->toBe(['Kost Disetujui']);
});

test('a kost with rooms available appears in both scopes', function () {
    $owner = complaintOwner();
    complaintKost($owner);
    complaintRoomType(complaintKost($owner), ['available_rooms' => 3]);

    expect(Kost::query()->tampilKatalog()->count())->toBe(2)
        ->and(Kost::query()->tampilPublik()->count())->toBe(1);
});
