<?php

use App\Models\Facility;
use App\Models\Kost;
use App\Models\KostDocument;
use App\Models\Role;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function verificationPageProps(TestResponse $response): array
{
    $page = json_decode(json_encode($response->viewData('page')), true);

    return is_array($page['props'] ?? null) ? $page['props'] : [];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function verificationUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function verificationKost(User $owner, array $attributes = []): Kost
{
    return Kost::create(array_merge([
        'owner_id' => $owner->id,
        'name' => 'Kost Mawar',
        'address' => 'Jl. Mawar No. 12',
        'city' => 'Bandung',
        'latitude' => '-6.9175000',
        'longitude' => '107.6191000',
        'type' => 'campur',
        'status' => 'menunggu_verifikasi',
    ], $attributes));
}

test('verified admin can open both pages while other roles and guests cannot', function () {
    $admin = verificationUser('admin');
    $customer = verificationUser('customer');
    $owner = verificationUser('pemilik_kost', [
        'whatsapp_number' => '6281234567890',
        'whatsapp_verified_at' => now(),
    ]);
    $kost = verificationKost($owner);

    $this->actingAs($admin)
        ->get(route('admin.kosts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/kosts/index')
            ->has('kosts.data', 1)
            ->where('kosts.data.0.name', 'Kost Mawar')
            ->where('kosts.data.0.owner_name', $owner->name)
            ->where('filters.status', null));

    $this->actingAs($admin)
        ->get(route('admin.kosts.show', $kost))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/kosts/show'));

    $this->actingAs($customer)
        ->getJson(route('admin.kosts.index'))
        ->assertForbidden()
        ->assertJsonMissingPath('props');

    $this->actingAs($owner)
        ->getJson(route('admin.kosts.show', $kost))
        ->assertForbidden()
        ->assertJsonMissingPath('props');

    auth()->logout();

    $this->get(route('admin.kosts.index'))->assertRedirect(route('login'));
    $this->get(route('admin.kosts.show', $kost))->assertRedirect(route('login'));
});

test('list shows ten newest rows per page and skips soft deleted kosts', function () {
    $admin = verificationUser('admin');
    $owner = verificationUser('pemilik_kost');

    for ($i = 1; $i <= 25; $i++) {
        $kost = verificationKost($owner, ['name' => "Kost {$i}"]);
        $kost->created_at = now()->subDays(25 - $i);
        $kost->save();
    }

    verificationKost($owner, ['name' => 'Kost terhapus'])->delete();

    $this->actingAs($admin)
        ->get(route('admin.kosts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kosts.total', 25)
            ->where('kosts.per_page', 10)
            ->where('kosts.last_page', 3)
            ->has('kosts.data', 10)
            ->where('kosts.data.0.name', 'Kost 25'));

    $this->actingAs($admin)
        ->get(route('admin.kosts.index', ['page' => 3]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kosts.current_page', 3)
            ->has('kosts.data', 5));
});

test('status filter narrows the list and unknown values are ignored', function () {
    $admin = verificationUser('admin');
    $owner = verificationUser('pemilik_kost');

    verificationKost($owner, ['name' => 'Menunggu satu']);
    verificationKost($owner, ['name' => 'Menunggu dua']);
    verificationKost($owner, [
        'name' => 'Sudah disetujui',
        'status' => 'disetujui',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.kosts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts.data', 3)
            ->where('filters.status', null));

    $this->actingAs($admin)
        ->get(route('admin.kosts.index', ['status' => 'disetujui']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts.data', 1)
            ->where('kosts.data.0.name', 'Sudah disetujui')
            ->where('filters.status', 'disetujui'));

    $this->actingAs($admin)
        ->get(route('admin.kosts.index', ['status' => 'tidak_dikenal']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts.data', 3)
            ->where('filters.status', null));
});

test('date filters use submission dates and ignore malformed values', function () {
    $admin = verificationUser('admin');
    $owner = verificationUser('pemilik_kost');

    foreach (['2026-11-20', '2026-11-25'] as $index => $date) {
        $kost = verificationKost($owner, ['name' => "Kost {$date}"]);
        $kost->created_at = "{$date} 09:30:00";
        $kost->save();
    }

    $this->actingAs($admin)
        ->get(route('admin.kosts.index', [
            'dari' => '2026-11-22',
            'sampai' => '2026-11-26',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts.data', 1)
            ->where('kosts.data.0.name', 'Kost 2026-11-25')
            ->where('filters.dari', '2026-11-22')
            ->where('filters.sampai', '2026-11-26'));

    $this->actingAs($admin)
        ->get(route('admin.kosts.index', ['dari' => 'bukan-tanggal']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts.data', 2)
            ->where('filters.dari', null));

    $this->actingAs($admin)
        ->get(route('admin.kosts.index', [
            'dari' => '2026-11-26',
            'sampai' => '2026-11-20',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts.data', 0)
            ->where('kosts.total', 0));
});

test('pending deletion filter combines with status and dates and survives pagination', function () {
    $admin = verificationUser('admin');
    $owner = verificationUser('pemilik_kost');

    for ($index = 1; $index <= 12; $index++) {
        $kost = verificationKost($owner, [
            'name' => "Permintaan hapus {$index}",
            'status' => 'ditolak',
            'deletion_requested_at' => now(),
        ]);
        $kost->created_at = '2026-12-01 09:00:00';
        $kost->save();
    }

    for ($index = 1; $index <= 2; $index++) {
        $kost = verificationKost($owner, [
            'name' => "Tanpa permintaan {$index}",
            'status' => 'ditolak',
        ]);
        $kost->created_at = '2026-12-01 09:00:00';
        $kost->save();
    }

    $approvedRequest = verificationKost($owner, [
        'name' => 'Permintaan pada status lain',
        'status' => 'disetujui',
        'deletion_requested_at' => now(),
    ]);
    $approvedRequest->created_at = '2026-12-01 09:00:00';
    $approvedRequest->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.kosts.index', [
            'status' => 'ditolak',
            'dari' => '2026-12-01',
            'sampai' => '2026-12-01',
            'permintaan_hapus' => '1',
        ]));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kosts.data', 10)
            ->where('kosts.total', 12)
            ->where('kosts.data.0.deletion_requested', true)
            ->where('filters.status', 'ditolak')
            ->where('filters.dari', '2026-12-01')
            ->where('filters.sampai', '2026-12-01')
            ->where('filters.permintaan_hapus', '1'));

    $props = verificationPageProps($response);
    $nextPageUrl = $props['kosts']['next_page_url'] ?? null;

    expect($nextPageUrl)->toContain('status=ditolak')
        ->toContain('dari=2026-12-01')
        ->toContain('sampai=2026-12-01')
        ->toContain('permintaan_hapus=1');

    $this->actingAs($admin)
        ->get($nextPageUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kosts.current_page', 2)
            ->has('kosts.data', 2)
            ->where('kosts.data.0.deletion_requested', true)
            ->where('filters.permintaan_hapus', '1'));

    $this->actingAs($admin)
        ->get(route('admin.kosts.index', [
            'status' => 'ditolak',
            'permintaan_hapus' => 'invalid',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kosts.total', 14)
            ->where('filters.permintaan_hapus', null));
});

test('filters stay on the navigation links to the second page', function () {
    $admin = verificationUser('admin');
    $owner = verificationUser('pemilik_kost');

    for ($i = 1; $i <= 12; $i++) {
        verificationKost($owner, [
            'name' => "Ditolak {$i}",
            'status' => 'ditolak',
        ]);
    }

    verificationKost($owner, [
        'name' => 'Disetujui',
        'status' => 'disetujui',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.kosts.index', ['status' => 'ditolak']));

    $response->assertOk();

    $props = verificationPageProps($response);
    $nextPageUrl = $props['kosts']['next_page_url'] ?? null;

    expect($nextPageUrl)->toContain('status=ditolak');

    $this->actingAs($admin)
        ->get($nextPageUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kosts.current_page', 2)
            ->has('kosts.data', 2)
            ->where('kosts.data.0.status', 'ditolak'));
});

test('detail exposes a pending deletion request for admin review', function () {
    $admin = verificationUser('admin');
    $owner = verificationUser('pemilik_kost');
    $kost = verificationKost($owner, [
        'status' => 'disetujui',
        'deletion_requested_at' => '2026-12-01 10:30:00',
        'deletion_reason' => 'Pemilik tidak lagi mengelola kost ini.',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.kosts.show', $kost))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/kosts/show')
            ->where('kost.deletion_requested_at', '2026-12-01 10:30')
            ->where('kost.deletion_reason', 'Pemilik tidak lagi mengelola kost ini.')
            ->where('kost.deletion_rejection_reason', null));
});

test('detail shows identity owner facilities rules photos documents and review history', function () {
    $admin = verificationUser('admin');
    $owner = verificationUser('pemilik_kost', [
        'whatsapp_number' => '6281234567890',
    ]);
    $reviewer = verificationUser('admin', ['name' => 'Admin Pemeriksa']);

    $kost = verificationKost($owner, [
        'name' => 'Kost Lengkap',
        'description' => 'Lingkungan tenang dekat kampus.',
        'status' => 'ditolak',
        'status_reason' => 'NIB belum jelas.',
        'reviewed_by' => $reviewer->id,
        'reviewed_at' => now()->subDay(),
    ]);

    $kost->photos()->create([
        'category' => 'bangunan',
        'photo_path' => 'kost-photos/satu.jpg',
        'sort_order' => 0,
        'is_primary' => true,
    ]);
    $kost->photos()->create([
        'category' => 'bangunan',
        'photo_path' => 'kost-photos/dua.jpg',
        'sort_order' => 1,
        'is_primary' => false,
    ]);

    $facility = Facility::create([
        'name' => 'WiFi',
        'scope' => 'umum',
        'icon' => 'wifi',
    ]);
    $kost->facilities()->attach($facility);

    $rule = Rule::create([
        'name' => 'Dilarang merokok',
        'scope' => 'kost',
    ]);
    $kost->kostRules()->attach($rule);

    KostDocument::create([
        'kost_id' => $kost->id,
        'type' => 'nib',
        'file_path' => 'kost-documents/nib.pdf',
    ]);

    config(['services.geoapify.key' => 'kunci-peta']);

    $this->actingAs($admin)
        ->get(route('admin.kosts.show', $kost))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/kosts/show')
            ->where('kost.name', 'Kost Lengkap')
            ->where('kost.description', 'Lingkungan tenang dekat kampus.')
            ->where('kost.owner.name', $owner->name)
            ->where('kost.owner.email', $owner->email)
            ->where('kost.owner.whatsapp_number', '6281234567890')
            ->where('geoapifyKey', 'kunci-peta')
            ->has('kost.photos', 2)
            ->has('kost.facilities', 1)
            ->where('kost.facilities.0.name', 'WiFi')
            ->has('kost.rules', 1)
            ->where('kost.rules.0.name', 'Dilarang merokok')
            ->has('kost.documents', 5)
            ->where('kost.documents.3.type', 'nib')
            ->where('kost.documents.3.required', true)
            ->where('kost.documents.3.uploaded', true)
            ->where('kost.documents.4.type', 'surat_pernyataan')
            ->where('kost.documents.4.uploaded', false)
            ->where('kost.review.reviewer', 'Admin Pemeriksa')
            ->where('kost.review.reason', 'NIB belum jelas.'));

    $response = $this->actingAs($admin)
        ->get(route('admin.kosts.show', $kost));

    $props = verificationPageProps($response);
    $url = $props['kost']['documents'][3]['url'] ?? null;

    expect($url)
        ->toBeString()
        ->toContain('signature=')
        ->toContain('expires=');
});

test('detail omits review history and map key when they are unavailable', function () {
    $admin = verificationUser('admin');
    $owner = verificationUser('pemilik_kost');
    $kost = verificationKost($owner);

    config(['services.geoapify.key' => null]);

    $this->actingAs($admin)
        ->get(route('admin.kosts.show', $kost))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kost.review', null)
            ->where('kost.documents.0.uploaded', false)
            ->where('geoapifyKey', null));
});

test('verification pages expose no generic crud routes', function () {
    expect(Route::has('admin.kosts.index'))->toBeTrue()
        ->and(Route::has('admin.kosts.show'))->toBeTrue()
        ->and(Route::has('admin.kosts.store'))->toBeFalse()
        ->and(Route::has('admin.kosts.update'))->toBeFalse()
        ->and(Route::has('admin.kosts.destroy'))->toBeFalse();
});
