<?php

use App\Models\Facility;
use App\Models\Kost;
use App\Models\KostDocument;
use App\Models\Photo;
use App\Models\Role;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function updateKostUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function updateKostOwner(array $attributes = []): User
{
    return updateKostUser('pemilik_kost', array_merge([
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function updateKostFixture(User $owner, array $attributes = [], int $photoCount = 1): Kost
{
    $kost = Kost::create(array_merge([
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Melati No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
        'description' => 'Kost nyaman.',
        'status' => 'disetujui',
    ], $attributes));

    for ($index = 0; $index < $photoCount; $index++) {
        $path = "kosts/lama-{$index}.webp";
        Storage::disk('public')->put($path, 'foto');

        Photo::create([
            'kost_id' => $kost->id,
            'category' => 'bangunan',
            'photo_path' => $path,
            'sort_order' => $index,
            'is_primary' => $index === 0,
        ]);
    }

    return $kost;
}

function updateKostFacility(string $name = 'WiFi'): Facility
{
    return Facility::create(['name' => $name, 'scope' => 'umum', 'icon' => 'wifi']);
}

function updateKostRule(string $name = 'Dilarang merokok'): Rule
{
    return Rule::create(['name' => $name, 'scope' => 'kost', 'icon' => 'cigarette-off']);
}

function updateKostDocument(Kost $kost, string $type, string $path): KostDocument
{
    Storage::disk('local')->put($path, 'dokumen');

    return $kost->documents()->create([
        'type' => $type,
        'file_path' => $path,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function updateKostPayload(Facility $facility, Rule $rule, array $overrides = []): array
{
    return array_merge([
        'name' => 'Kost Melati Baru',
        'type' => 'putri',
        'description' => 'Deskripsi baru.',
        'facilities' => [$facility->id],
        'rules' => [$rule->id],
        'photos' => [],
        'remove_photos' => [],
    ], $overrides);
}

it('ignores address, city, and coordinates that are sent on update', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility();
    $rule = updateKostRule();
    $kost = updateKostFixture($owner);

    $this->actingAs($owner)
        ->put(route('owner.kosts.update', $kost), updateKostPayload($facility, $rule, [
            'name' => 'Kost Melati Baru',
            'address' => 'Jl. Lain No. 99',
            'city' => 'Kota Lain',
            'latitude' => '-7.2000000',
            'longitude' => '108.3000000',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('owner.kosts.index'));

    $kost->refresh();

    expect($kost->name)->toBe('Kost Melati Baru')
        ->and($kost->address)->toBe('Jl. Melati No. 1')
        ->and($kost->city)->toBe('Bandung')
        ->and((float) $kost->latitude)->toBe(-6.9)
        ->and((float) $kost->longitude)->toBe(107.6);
});

it('updates editable fields, pivots, and photos while keeping one primary', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility('Kasur');
    $rule = updateKostRule();
    $kost = updateKostFixture($owner, [], 2);

    $photos = $kost->photos()->orderBy('sort_order')->get();
    $removed = $photos->first();
    $kept = $photos->last();

    $this->actingAs($owner)
        ->put(route('owner.kosts.update', $kost), updateKostPayload($facility, $rule, [
            'name' => 'Kost Melati Baru',
            'facilities' => [$facility->id],
            'remove_photos' => [$removed->id],
            'primary_photo_id' => $kept->id,
            'photos' => [UploadedFile::fake()->image('baru.jpg', 800, 600)],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('owner.kosts.index'));

    $kost->refresh();

    expect($kost->name)->toBe('Kost Melati Baru')
        ->and($kost->type)->toBe('putri')
        ->and($kost->description)->toBe('Deskripsi baru.')
        ->and($kost->facilities()->pluck('facilities.id')->all())->toBe([$facility->id])
        ->and($kost->kostRules()->pluck('rules.id')->all())->toBe([$rule->id]);

    $remaining = $kost->photos()->whereNull('room_type_id')->orderBy('sort_order')->get();
    $added = $remaining->firstWhere('id', '!=', $kept->id);

    expect($remaining)->toHaveCount(2)
        ->and($kost->photos()->whereNull('room_type_id')->where('is_primary', true)->count())->toBe(1)
        ->and($kost->photos()->whereNull('room_type_id')->where('is_primary', true)->value('id'))->toBe($kept->id)
        ->and(Storage::disk('public')->exists($removed->photo_path))->toBeFalse()
        ->and(Storage::disk('public')->exists($kept->photo_path))->toBeTrue()
        ->and($added)->not->toBeNull()
        ->and(Storage::disk('public')->exists($added->photo_path))->toBeTrue();
});

it('rejects removing every photo and keeps the saved rows', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility();
    $rule = updateKostRule();
    $kost = updateKostFixture($owner);
    $photo = $kost->photos()->firstOrFail();

    $this->actingAs($owner)
        ->put(route('owner.kosts.update', $kost), updateKostPayload($facility, $rule, [
            'remove_photos' => [$photo->id],
        ]))
        ->assertSessionHasErrors('remove_photos');

    expect($kost->fresh()->name)->toBe('Kost Melati')
        ->and($kost->photos()->whereNull('room_type_id')->count())->toBe(1)
        ->and(Storage::disk('public')->exists($photo->photo_path))->toBeTrue();
});

it('moves the primary marker to the saved photo selected by the owner', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility();
    $rule = updateKostRule();
    $kost = updateKostFixture($owner, [], 3);
    $third = $kost->photos()->orderBy('sort_order')->get()[2];

    $this->actingAs($owner)
        ->put(route('owner.kosts.update', $kost), updateKostPayload($facility, $rule, [
            'primary_photo_id' => $third->id,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('owner.kosts.index'));

    expect($kost->photos()->whereNull('room_type_id')->where('is_primary', true)->pluck('id')->all())
        ->toBe([$third->id]);
});

it('removes a newly written file when the update fails', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility();
    $rule = updateKostRule();
    $kost = updateKostFixture($owner);
    $savedPath = $kost->photos()->firstOrFail()->photo_path;

    Kost::updating(fn () => throw new RuntimeException('Gagal disengaja.'));

    $this->withoutExceptionHandling();

    try {
        expect(fn () => $this->actingAs($owner)->put(
            route('owner.kosts.update', $kost),
            updateKostPayload($facility, $rule, [
                'photos' => [UploadedFile::fake()->image('baru.jpg', 800, 600)],
            ]),
        ))->toThrow(RuntimeException::class, 'Gagal disengaja.');
    } finally {
        Kost::flushEventListeners();
    }

    expect($kost->fresh()->name)->toBe('Kost Melati')
        ->and(Storage::disk('public')->allFiles())->toBe([$savedPath])
        ->and($kost->photos()->whereNull('room_type_id')->count())->toBe(1);
});

it('ignores document uploads while the kost is not rejected', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility();
    $rule = updateKostRule();
    $kost = updateKostFixture($owner, ['status' => 'disetujui']);
    $document = updateKostDocument($kost, 'nib', 'kost-documents/nib-lama.pdf');

    $this->actingAs($owner)
        ->put(route('owner.kosts.update', $kost), updateKostPayload($facility, $rule, [
            'documents' => [
                'nib' => UploadedFile::fake()->create('nib-baru.pdf', 100, 'application/pdf'),
            ],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('owner.kosts.index'));

    $current = $kost->documents()->where('type', 'nib')->firstOrFail();

    expect($current->id)->toBe($document->id)
        ->and($current->file_path)->toBe('kost-documents/nib-lama.pdf')
        ->and(Storage::disk('local')->allFiles())->toBe(['kost-documents/nib-lama.pdf']);
});

it('replaces a document row and its old file only when the kost is rejected', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility();
    $rule = updateKostRule();
    $kost = updateKostFixture($owner, ['status' => 'ditolak']);
    $nib = updateKostDocument($kost, 'nib', 'kost-documents/nib-lama.pdf');
    updateKostDocument($kost, 'surat_pernyataan', 'kost-documents/surat-lama.pdf');

    $this->actingAs($owner)
        ->put(route('owner.kosts.update', $kost), updateKostPayload($facility, $rule, [
            'documents' => [
                'nib' => UploadedFile::fake()->create('nib-baru.pdf', 100, 'application/pdf'),
            ],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('owner.kosts.index'));

    $current = $kost->documents()->where('type', 'nib')->firstOrFail();

    expect($current->id)->not->toBe($nib->id)
        ->and($current->file_path)->not->toBe('kost-documents/nib-lama.pdf')
        ->and(Storage::disk('local')->exists($current->file_path))->toBeTrue()
        ->and(Storage::disk('local')->exists('kost-documents/nib-lama.pdf'))->toBeFalse()
        ->and($kost->documents()->where('type', 'surat_pernyataan')->value('file_path'))
        ->toBe('kost-documents/surat-lama.pdf')
        ->and(Storage::disk('local')->exists('kost-documents/surat-lama.pdf'))->toBeTrue();
});

it('shows the edit form with the saved kost data', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility();
    $rule = updateKostRule();
    $kost = updateKostFixture($owner, ['status' => 'ditolak'], 2);

    $kost->facilities()->attach($facility->id);
    $kost->kostRules()->attach($rule->id);
    updateKostDocument($kost, 'nib', 'kost-documents/nib.pdf');

    $firstPhoto = $kost->photos()->orderBy('sort_order')->firstOrFail();

    $this->actingAs($owner)
        ->get(route('owner.kosts.edit', $kost))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/kosts/edit')
            ->where('kost.id', $kost->id)
            ->where('kost.name', 'Kost Melati')
            ->where('kost.type', 'putra')
            ->where('kost.description', 'Kost nyaman.')
            ->where('kost.status', 'ditolak')
            ->where('kost.facilities', [$facility->id])
            ->where('kost.rules', [$rule->id])
            ->has('kost.photos', 2)
            ->where('kost.photos.0.id', $firstPhoto->id)
            ->where('kost.photos.0.is_primary', true)
            ->where('kost.documents', ['nib'])
            ->has('facilities', 1)
            ->where('facilities.0.id', $facility->id)
            ->has('rules', 1)
            ->where('rules.0.id', $rule->id)
        );
});

it('forbids editing or updating a kost owned by someone else', function () {
    $owner = updateKostOwner();
    $other = updateKostOwner();
    $kost = updateKostFixture($owner);

    $this->actingAs($other)
        ->get(route('owner.kosts.edit', $kost))
        ->assertForbidden();

    $this->actingAs($other)
        ->put(route('owner.kosts.update', $kost), [
            'name' => 'Kost Lain',
            'type' => 'putra',
        ])
        ->assertForbidden();

    expect($kost->fresh()->name)->toBe('Kost Melati');
});

it('redirects back to the list with a toast after saving', function () {
    $owner = updateKostOwner();
    $facility = updateKostFacility();
    $rule = updateKostRule();
    $kost = updateKostFixture($owner);

    $response = $this->actingAs($owner)
        ->put(route('owner.kosts.update', $kost), updateKostPayload($facility, $rule));

    $response->assertRedirect(route('owner.kosts.index'));

    $flash = $response->getSession()->get('inertia.flash_data');

    expect($flash['toast'] ?? null)->toBe([
        'type' => 'success',
        'message' => 'Perubahan kost disimpan.',
    ]);
});
