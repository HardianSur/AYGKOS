<?php

use App\Models\Kost;
use App\Models\RoomType;
use App\Models\Rule;
use App\Models\User;
use Database\Seeders\RuleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('rule names are unique regardless of letter case', function () {
    Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);

    expect(fn () => DB::transaction(fn () => Rule::create([
        'name' => 'dilarang merokok',
        'scope' => 'kost',
    ])))->toThrow(QueryException::class);
});

test('a rule cannot be stored without an icon', function () {
    expect(fn () => DB::table('rules')->insert([
        'id' => (string) Str::uuid7(),
        'name' => 'Tanpa ikon',
        'scope' => 'kost',
        'icon' => null,
    ]))->toThrow(QueryException::class);
});

test('a kost rule cannot be attached to a room type', function () {
    $owner = User::factory()->create();
    $kost = Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Contoh 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
    ]);
    $roomType = RoomType::create([
        'kost_id' => $kost->id,
        'name' => 'Kamar AC',
        'price_per_month' => 900000,
        'total_rooms' => 5,
        'available_rooms' => 3,
    ]);

    $roomRule = Rule::create(['name' => 'Hanya untuk satu orang', 'scope' => 'kamar']);
    $kostRule = Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);

    $roomType->rules()->attach($roomRule->id);

    expect($roomType->rules()->count())->toBe(1);

    expect(fn () => DB::transaction(fn () => $roomType->rules()->attach($kostRule->id)))
        ->toThrow(QueryException::class);
});

test('the rule seeder matches names without case and preserves existing scope and assignments', function () {
    $owner = User::factory()->create();
    $kost = Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Contoh 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
    ]);
    $roomType = RoomType::create([
        'kost_id' => $kost->id,
        'name' => 'Kamar AC',
        'price_per_month' => 900000,
        'total_rooms' => 5,
        'available_rooms' => 3,
    ]);
    $rule = Rule::create([
        'name' => 'TIDAK BOLEH MEMBAWA HEWAN PELIHARAAN',
        'scope' => 'kamar',
        'icon' => 'house',
    ]);
    $roomType->rules()->attach($rule->id);

    (new RuleSeeder)->run();

    expect($rule->fresh())
        ->id->toBe($rule->id)
        ->name->toBe('Tidak boleh membawa hewan peliharaan')
        ->scope->toBe('kamar')
        ->icon->toBe('paw-print');

    expect($roomType->rules()->whereKey($rule->id)->exists())->toBeTrue();
});
