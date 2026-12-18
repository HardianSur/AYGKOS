<?php

use App\Actions\Complaint\RespondToComplaint;
use App\Models\Notification;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Complaint/helpers.php';

test('only an active verified admin may open the complaint queue', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $unverified = complaintAdmin(['email_verified_at' => null]);
    $inactive = complaintAdmin(['is_active' => false]);

    complaintRow($customer);

    $this->actingAs($admin)
        ->get(route('admin.complaints.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/complaints/index'));

    $this->actingAs($customer)->getJson(route('admin.complaints.index'))->assertForbidden();
    $this->actingAs($owner)->getJson(route('admin.complaints.index'))->assertForbidden();
    $this->actingAs($unverified)->getJson(route('admin.complaints.index'))->assertForbidden();
    $this->actingAs($inactive)->getJson(route('admin.complaints.index'))->assertForbidden();

    auth()->logout();
    $this->get(route('admin.complaints.index'))->assertRedirect(route('login'));
});

test('the queue lists every complaint newest first and paginates ten rows', function () {
    $admin = complaintAdmin();
    $first = complaintCustomer();
    $second = complaintOwner();

    for ($index = 0; $index < 11; $index++) {
        complaintRow($index % 2 === 0 ? $first : $second, [
            'title' => "Aduan {$index}",
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.complaints.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 10)
            ->where('complaints.total', 11)
            ->where('complaints.last_page', 2)
        );

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('complaints.data', 1));
});

test('status and category filters combine and unknown values are ignored', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();

    complaintRow($customer, ['title' => 'Cocok', 'status' => 'diproses', 'category' => 'laporan_kost']);
    complaintRow($customer, ['title' => 'Salah status', 'status' => 'baru', 'category' => 'laporan_kost']);
    complaintRow($customer, ['title' => 'Salah kategori', 'status' => 'diproses', 'category' => 'lainnya']);

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', [
            'status' => 'diproses',
            'category' => 'laporan_kost',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 1)
            ->where('complaints.data.0.title', 'Cocok')
            ->where('filters.status', 'diproses')
            ->where('filters.category', 'laporan_kost')
        );

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['status' => 'kadaluarsa']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 3)
            ->where('filters.status', null)
        );
});

test('search matches title, description, complainant, and kost, and combines with filters', function () {
    $admin = complaintAdmin();
    $owner = complaintOwner();
    $kost = complaintKost($owner, ['name' => 'Kost Anggrek Melati']);
    $sinta = complaintCustomer(['name' => 'Sinta Pengadu', 'email' => 'sinta@example.test']);
    $budi = complaintCustomer(['name' => 'Budi Lain', 'email' => 'budi@example.test']);

    complaintRow($sinta, ['title' => 'Kamar bocor parah', 'description' => 'Air menetes', 'status' => 'baru', 'kost_id' => $kost->id]);
    complaintRow($budi, ['title' => 'Aduan lain', 'description' => 'Deskripsi soal atap rusak', 'status' => 'baru']);
    complaintRow($budi, ['title' => 'Aduan lain lagi', 'description' => 'Deskripsi biasa', 'status' => 'diproses']);

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['q' => 'BOCOR']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 1)
            ->where('complaints.data.0.title', 'Kamar bocor parah')
            ->where('filters.q', 'BOCOR'));

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['q' => 'atap rusak']))
        ->assertInertia(fn (Assert $page) => $page->has('complaints.data', 1));

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['q' => 'sinta@example']))
        ->assertInertia(fn (Assert $page) => $page->has('complaints.data', 1));

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['q' => 'Anggrek']))
        ->assertInertia(fn (Assert $page) => $page->has('complaints.data', 1));

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['q' => 'aduan lain', 'status' => 'diproses']))
        ->assertInertia(fn (Assert $page) => $page->has('complaints.data', 1));

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['q' => '   ']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 3)
            ->where('filters.q', null));
});

test('search treats percent as a literal character', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();

    complaintRow($customer, ['title' => 'Diskon 100% hari ini']);
    complaintRow($customer, ['title' => 'Diskon 1000 hari ini']);

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', ['q' => '100%']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 1)
            ->where('complaints.data.0.title', 'Diskon 100% hari ini'));
});

test('the filters survive pagination links', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();

    for ($index = 0; $index < 12; $index++) {
        complaintRow($customer, [
            'status' => 'diproses',
            'category' => 'laporan_kost',
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.complaints.index', [
            'status' => 'diproses',
            'category' => 'laporan_kost',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('complaints.next_page_url', fn (string $url) => str_contains($url, 'status=diproses')
                && str_contains($url, 'category=laporan_kost'))
        );
});

test('the detail shows the complainant, kost, room type, response, and signed attachments', function () {
    $admin = complaintAdmin();
    $owner = complaintOwner();
    $kost = complaintKost($owner);
    $roomType = complaintRoomType($kost, ['name' => 'Kamar AC']);
    $complaint = complaintRow($owner, [
        'category' => 'laporan_kost',
        'kost_id' => $kost->id,
        'room_type_id' => $roomType->id,
        'title' => 'Kost tidak sesuai foto',
        'admin_response' => 'Sedang diperiksa.',
        'status' => 'diproses',
    ]);

    $complaint->attachments()->create([
        'file_path' => "complaints/{$complaint->id}/bukti.pdf",
        'original_name' => 'bukti.pdf',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.complaints.show', $complaint))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/complaints/show')
            ->where('complaint.complainant.email', $owner->email)
            ->where('complaint.kost.name', $kost->name)
            ->where('complaint.room.name', 'Kamar AC')
            ->where('complaint.admin_response', 'Sedang diperiksa.')
            ->where('complaint.attachments.0.url', fn (string $url) => str_contains($url, 'signature='))
        );
});

test('a complaint without a kost still renders for the admin', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();
    $complaint = complaintRow($customer, ['category' => 'kendala_sistem', 'kost_id' => null]);

    $this->actingAs($admin)
        ->get(route('admin.complaints.show', $complaint))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('complaint.kost', null));
});

test('other roles cannot open the admin detail or respond', function () {
    $customer = complaintCustomer();
    $complaint = complaintRow($customer);

    $this->actingAs($customer)
        ->getJson(route('admin.complaints.show', $complaint))
        ->assertForbidden();

    $this->actingAs($customer)
        ->postJson(route('admin.complaints.respond', $complaint), [
            'status' => 'diproses',
            'admin_response' => 'Tanggapan.',
        ])
        ->assertForbidden();
});

test('responding changes the status, fills the columns, and notifies the complainant', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();
    $complaint = complaintRow($customer, ['title' => 'Kost tidak sesuai foto']);

    $this->actingAs($admin)
        ->post(route('admin.complaints.respond', $complaint), [
            'status' => 'diproses',
            'admin_response' => 'Kami sedang memeriksa laporan Anda.',
        ])
        ->assertRedirect();

    $complaint->refresh();

    expect($complaint->status)->toBe('diproses')
        ->and($complaint->admin_response)->toBe('Kami sedang memeriksa laporan Anda.')
        ->and($complaint->handled_by)->toBe($admin->id)
        ->and($complaint->responded_at)->not->toBeNull();

    $notification = Notification::query()->sole();

    expect($notification->user_id)->toBe($customer->id)
        ->and($notification->type)->toBe('aduan_diperbarui')
        ->and($notification->message)->toContain('Kost tidak sesuai foto')
        ->and($notification->message)->toContain('diproses')
        ->and($notification->reference_type)->toBe('complaint')
        ->and($notification->reference_id)->toBe($complaint->id)
        ->and($notification->read_at)->toBeNull();
});

test('a new response replaces the previous one from any status', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();
    $complaint = complaintRow($customer, [
        'status' => 'selesai',
        'admin_response' => 'Tanggapan lama.',
    ]);

    app(RespondToComplaint::class)->handle($complaint, $admin, [
        'status' => 'diproses',
        'admin_response' => 'Tanggapan baru.',
    ]);

    expect($complaint->fresh()?->status)->toBe('diproses')
        ->and($complaint->fresh()?->admin_response)->toBe('Tanggapan baru.');
});

test('an invalid status or an empty response is rejected', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();
    $complaint = complaintRow($customer);

    $this->actingAs($admin)
        ->from(route('admin.complaints.show', $complaint))
        ->post(route('admin.complaints.respond', $complaint), [
            'status' => 'ditutup',
            'admin_response' => 'Tanggapan.',
        ])
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->from(route('admin.complaints.show', $complaint))
        ->post(route('admin.complaints.respond', $complaint), [
            'status' => 'diproses',
            'admin_response' => '',
        ])
        ->assertSessionHasErrors('admin_response');
});

test('a failed notification rolls back the status and response', function () {
    $admin = complaintAdmin();
    $customer = complaintCustomer();
    $complaint = complaintRow($customer, [
        'status' => 'baru',
        'admin_response' => null,
    ]);

    Notification::creating(fn () => throw new RuntimeException('Notification failed.'));

    expect(fn () => app(RespondToComplaint::class)->handle($complaint, $admin, [
        'status' => 'diproses',
        'admin_response' => 'Tanggapan gagal.',
    ]))->toThrow(RuntimeException::class);

    $complaint->refresh();

    expect($complaint->status)->toBe('baru')
        ->and($complaint->admin_response)->toBeNull()
        ->and($complaint->handled_by)->toBeNull()
        ->and(Notification::count())->toBe(0);
});

test('the admin complaint routes only expose index, show, and respond', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_starts_with((string) $route->getName(), 'admin.complaints.'));

    expect($routes->map(fn ($route): string => (string) $route->getName())->sort()->values()->all())->toBe([
        'admin.complaints.index',
        'admin.complaints.respond',
        'admin.complaints.show',
    ]);
});
