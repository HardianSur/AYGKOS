<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Complaint/helpers.php';

/**
 * @param  array<string, mixed>  $attributes
 */
function dashboardAdmin(array $attributes = []): User
{
    return complaintUser('admin', $attributes);
}

function dashboardSetCreatedAt(Model $model, string $value): void
{
    $model->forceFill(['created_at' => $value])->save();
}

test('only an active verified admin may open the dashboard', function () {
    $admin = dashboardAdmin();
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $inactive = dashboardAdmin(['is_active' => false]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('dashboard'));

    $this->actingAs($customer)
        ->getJson(route('admin.dashboard'))
        ->assertForbidden()
        ->assertJsonMissingPath('props');

    $this->actingAs($owner)
        ->getJson(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($inactive)
        ->getJson(route('admin.dashboard'))
        ->assertForbidden();
});

test('kost per status covers five statuses and excludes soft deleted kosts', function () {
    $admin = dashboardAdmin();
    $owner = complaintOwner();

    complaintKost($owner, ['status' => 'menunggu_verifikasi']);
    complaintKost($owner, ['status' => 'disetujui']);
    complaintKost($owner, ['status' => 'disetujui']);
    complaintKost($owner, ['status' => 'ditolak']);
    $deleted = complaintKost($owner, ['status' => 'ditangguhkan']);
    $deleted->delete();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kostStatusCounts', 5)
            ->where('kostStatusCounts.0.status', 'menunggu_verifikasi')
            ->where('kostStatusCounts.0.count', 1)
            ->where('kostStatusCounts.1.status', 'disetujui')
            ->where('kostStatusCounts.1.count', 2)
            ->where('kostStatusCounts.2.status', 'ditolak')
            ->where('kostStatusCounts.2.count', 1)
            ->where('kostStatusCounts.3.status', 'ditangguhkan')
            ->where('kostStatusCounts.3.count', 0)
            ->where('kostStatusCounts.4.status', 'nonaktif')
            ->where('kostStatusCounts.4.count', 0)
            ->where('pendingKosts', 1));
});

test('complaint counts cover every status and category', function () {
    $admin = dashboardAdmin();
    $customer = complaintCustomer();

    complaintRow($customer, ['status' => 'baru', 'category' => 'laporan_kost']);
    complaintRow($customer, ['status' => 'baru', 'category' => 'laporan_kost']);
    complaintRow($customer, ['status' => 'diproses', 'category' => 'kendala_sistem']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaintStatusCounts', 3)
            ->where('complaintStatusCounts.0.status', 'baru')
            ->where('complaintStatusCounts.0.count', 2)
            ->where('complaintStatusCounts.1.status', 'diproses')
            ->where('complaintStatusCounts.1.count', 1)
            ->where('complaintStatusCounts.2.status', 'selesai')
            ->where('complaintStatusCounts.2.count', 0)
            ->has('complaintCategoryCounts', 4)
            ->where('complaintCategoryCounts.0.category', 'laporan_kost')
            ->where('complaintCategoryCounts.0.count', 2)
            ->where('complaintCategoryCounts.1.category', 'laporan_pengguna')
            ->where('complaintCategoryCounts.1.count', 0)
            ->where('complaintCategoryCounts.2.category', 'kendala_sistem')
            ->where('complaintCategoryCounts.2.count', 1)
            ->where('complaintCategoryCounts.3.category', 'lainnya')
            ->where('complaintCategoryCounts.3.count', 0)
            ->where('newComplaints', 2));
});

test('available rooms sum active room types on kosts that still exist', function () {
    $admin = dashboardAdmin();
    $owner = complaintOwner();

    $kost = complaintKost($owner);
    complaintRoomType($kost, ['available_rooms' => 4, 'status' => 'aktif']);
    complaintRoomType($kost, [
        'available_rooms' => 6,
        'total_rooms' => 10,
        'status' => 'nonaktif',
    ]);
    $deletedRoomType = complaintRoomType($kost, [
        'available_rooms' => 5,
        'total_rooms' => 10,
        'status' => 'aktif',
    ]);
    $deletedRoomType->delete();

    $deletedKost = complaintKost($owner);
    complaintRoomType($deletedKost, [
        'available_rooms' => 3,
        'status' => 'aktif',
    ]);
    $deletedKost->delete();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('availableRooms', 4));
});

test('users per role come from the roles table including new roles', function () {
    $admin = dashboardAdmin();
    complaintCustomer();
    complaintCustomer();
    complaintOwner();
    complaintOwner();
    Role::create(['name' => 'staff']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('userRoleCounts', 5)
            ->where('userRoleCounts.0.role', 'admin')
            ->where('userRoleCounts.0.count', 1)
            ->where('userRoleCounts.1.role', 'customer')
            ->where('userRoleCounts.1.count', 2)
            ->where('userRoleCounts.2.role', 'pemilik_kost')
            ->where('userRoleCounts.2.count', 2)
            ->where('userRoleCounts.3.role', 'staff')
            ->where('userRoleCounts.3.count', 0)
            ->where('userRoleCounts.4.role', 'super_admin')
            ->where('userRoleCounts.4.count', 0));
});

test('the period limits kosts, complaints, and users but not available rooms', function () {
    $admin = dashboardAdmin();
    $owner = complaintOwner();
    $customerIn = complaintCustomer();
    $customerOut = complaintCustomer();

    dashboardSetCreatedAt($customerIn, '2026-11-10 09:00:00');
    dashboardSetCreatedAt($customerOut, '2026-12-03 09:00:00');

    $kostIn = complaintKost($owner, ['status' => 'disetujui']);
    dashboardSetCreatedAt($kostIn, '2026-11-05 10:00:00');

    $kostOut = complaintKost($owner, ['status' => 'disetujui']);
    dashboardSetCreatedAt($kostOut, '2026-12-02 10:00:00');

    $complaintIn = complaintRow($customerIn, ['status' => 'baru']);
    dashboardSetCreatedAt($complaintIn, '2026-11-10 11:00:00');

    $complaintOut = complaintRow($customerIn, ['status' => 'baru']);
    dashboardSetCreatedAt($complaintOut, '2026-12-05 11:00:00');

    complaintRoomType($kostIn, [
        'available_rooms' => 5,
        'total_rooms' => 10,
        'status' => 'aktif',
    ]);
    complaintRoomType($kostOut, ['available_rooms' => 2, 'status' => 'aktif']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard', [
            'dari' => '2026-11-01',
            'sampai' => '2026-11-30',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kostStatusCounts.1.count', 1)
            ->where('complaintStatusCounts.0.count', 1)
            ->where('userRoleCounts.1.role', 'customer')
            ->where('userRoleCounts.1.count', 1)
            ->where('pendingKosts', 0)
            ->where('newComplaints', 1)
            ->where('availableRooms', 7)
            ->where('filters.dari', '2026-11-01')
            ->where('filters.sampai', '2026-11-30'));
});

test('invalid dates are ignored without an error', function () {
    $admin = dashboardAdmin();
    $owner = complaintOwner();
    complaintKost($owner, ['status' => 'disetujui']);
    complaintRow(complaintCustomer(), ['status' => 'baru']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard', ['dari' => '2026-13-45']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kostStatusCounts.1.count', 1)
            ->where('complaintStatusCounts.0.count', 1)
            ->where('filters.dari', null)
            ->where('filters.sampai', null));
});

test('a reversed period is ignored and all data is counted', function () {
    $admin = dashboardAdmin();
    $owner = complaintOwner();
    complaintKost($owner, ['status' => 'disetujui']);
    complaintRow(complaintCustomer(), ['status' => 'baru']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard', [
            'dari' => '2026-12-01',
            'sampai' => '2026-11-01',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kostStatusCounts.1.count', 1)
            ->where('complaintStatusCounts.0.count', 1)
            ->where('filters.dari', null)
            ->where('filters.sampai', null));
});
