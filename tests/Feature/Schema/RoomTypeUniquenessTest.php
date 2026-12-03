<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @return array<string, mixed>
 */
function roomTypeUniquenessKost(): array
{
    $owner = User::factory()->create();
    $kostId = (string) Str::uuid7();

    DB::table('kosts')->insert([
        'id' => $kostId,
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Contoh 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
    ]);

    return ['id' => $kostId, 'owner_id' => $owner->id];
}

/**
 * @param  array<string, mixed>  $kost
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function roomTypeUniquenessRow(array $kost, array $attributes = []): array
{
    return $attributes + [
        'id' => (string) Str::uuid7(),
        'kost_id' => $kost['id'],
        'name' => 'AC',
        'price_per_month' => 900000,
        'total_rooms' => 5,
        'available_rooms' => 5,
    ];
}

it('uses a partial unique index on kost and name for rows that are not deleted', function () {
    $indexes = DB::select(
        "select indexname from pg_indexes where tablename = 'room_types' and indexname = 'room_types_kost_id_name_active_unique'",
    );

    expect($indexes)->toHaveCount(1);
});

it('frees a room type name for reuse after a soft delete', function () {
    $kost = roomTypeUniquenessKost();
    $deleted = roomTypeUniquenessRow($kost, ['deleted_at' => now()]);

    DB::table('room_types')->insert($deleted);
    DB::table('room_types')->insert(roomTypeUniquenessRow($kost, ['name' => 'AC']));

    expect(DB::table('room_types')->where('kost_id', $kost['id'])->whereNull('deleted_at')->count())->toBe(1)
        ->and(DB::table('room_types')->where('kost_id', $kost['id'])->count())->toBe(2);
});

it('rejects a duplicate room type name among rows that are not deleted', function () {
    $kost = roomTypeUniquenessKost();
    DB::table('room_types')->insert(roomTypeUniquenessRow($kost));

    expect(fn () => DB::transaction(fn () => DB::table('room_types')->insert(
        roomTypeUniquenessRow($kost),
    )))->toThrow(QueryException::class);

    expect(DB::table('room_types')->where('kost_id', $kost['id'])->count())->toBe(1);
});

it('allows the same room type name on a different kost', function () {
    $first = roomTypeUniquenessKost();
    $second = roomTypeUniquenessKost();

    DB::table('room_types')->insert(roomTypeUniquenessRow($first));
    DB::table('room_types')->insert(roomTypeUniquenessRow($second));

    expect(DB::table('room_types')->count())->toBe(2);
});
