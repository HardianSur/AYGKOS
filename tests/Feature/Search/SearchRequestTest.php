<?php

require_once __DIR__.'/helpers.php';

test('lat without lng is rejected', function () {
    $this->get(route('kosts.index', ['lat' => -6.93]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('lng');
});

test('lng without lat is rejected', function () {
    $this->get(route('kosts.index', ['lng' => 107.76]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('lat');
});

test('latitude and longitude outside their range are rejected', function (string $key, float $value) {
    $query = ['lat' => -6.93, 'lng' => 107.76, $key => $value];

    $this->get(route('kosts.index', $query))
        ->assertStatus(422)
        ->assertJsonValidationErrors($key);
})->with([
    ['lat', 91.0],
    ['lat', -91.0],
    ['lng', 181.0],
    ['lng', -181.0],
]);

test('harga_min above harga_max is rejected', function () {
    $this->get(route('kosts.index', ['harga_min' => 1000000, 'harga_max' => 500000]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('harga_min');
});

test('unknown tipe is rejected', function () {
    $this->get(route('kosts.index', ['tipe' => 'keluarga']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('tipe');
});

test('kota is accepted and echoed back', function () {
    $this->get(route('kosts.index', ['kota' => 'Bandung']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('filters.kota', 'Bandung'));
});

test('a kota longer than 255 characters is rejected', function () {
    $this->get(route('kosts.index', ['kota' => str_repeat('a', 256)]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('kota');
});

test('an empty kota becomes null', function () {
    $this->get(route('kosts.index', ['kota' => '']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('filters.kota', null));
});

test('unknown urut is rejected', function () {
    $this->get(route('kosts.index', ['urut' => 'terjauh']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('urut');
});

test('radius outside the allowed options is rejected', function (int $radius) {
    $this->get(route('kosts.index', ['lat' => -6.93, 'lng' => 107.76, 'radius' => $radius]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('radius');
})->with([0, 4, 6, 11]);

test('an allowed radius is accepted and echoed back', function () {
    $this->get(route('kosts.index', ['lat' => -6.93, 'lng' => 107.76, 'radius' => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('filters.radius', 2));
});

test('the default radius is one kilometer', function () {
    $this->get(route('kosts.index', ['lat' => -6.93, 'lng' => 107.76]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('filters.radius', 1));
});

test('group ids must exist in the master with a matching scope', function () {
    $umum = searchFacility('umum', 'Wifi');
    $kamar = searchFacility('kamar', 'AC');
    $ruleKost = searchRule('kost', 'Jam malam');
    $ruleKamar = searchRule('kamar', 'Tanpa rokok');

    $this->get(route('kosts.index', ['fasilitas_umum' => ['bukan-uuid']]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('fasilitas_umum.0');

    $this->get(route('kosts.index', ['fasilitas_umum' => [$kamar->id]]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('fasilitas_umum.0');

    $this->get(route('kosts.index', ['fasilitas_kamar' => [$umum->id]]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('fasilitas_kamar.0');

    $this->get(route('kosts.index', ['aturan_kost' => [$ruleKamar->id]]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('aturan_kost.0');

    $this->get(route('kosts.index', ['aturan_kamar' => [$ruleKost->id]]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('aturan_kamar.0');

    $this->get(route('kosts.index', [
        'fasilitas_umum' => [$umum->id],
        'fasilitas_kamar' => [$kamar->id],
        'aturan_kost' => [$ruleKost->id],
        'aturan_kamar' => [$ruleKamar->id],
    ]))->assertOk();
});

test('terdekat without a location still renders the results', function () {
    $this->get(route('kosts.index', ['urut' => 'terdekat']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.urut', 'terbaru'));
});

test('facility and rule masters are exposed per scope', function () {
    searchFacility('umum', 'Wifi');
    searchFacility('kamar', 'AC');
    searchRule('kost', 'Jam malam');
    searchRule('kamar', 'Tanpa rokok');

    $this->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('facilities.umum.0.name', 'Wifi')
            ->where('facilities.kamar.0.name', 'AC')
            ->where('rules.kost.0.name', 'Jam malam')
            ->where('rules.kamar.0.name', 'Tanpa rokok'));
});

test('filter groups are capped and deduplicated', function () {
    $tooMany = array_map(fn () => (string) Str::uuid(), range(1, 21));

    $this->get(route('kosts.index', ['fasilitas_umum' => $tooMany]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('fasilitas_umum');

    $id = (string) Str::uuid();

    $this->get(route('kosts.index', ['fasilitas_kamar' => [$id, $id]]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('fasilitas_kamar.0');
});
