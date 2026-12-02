<?php

use App\Actions\Kost\ApproveKost;
use App\Actions\Kost\RejectKost;
use App\Actions\Kost\SuspendKost;
use App\Models\Kost;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;

/**
 * @param  array<string, mixed>  $attributes
 */
function reviewActionUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function reviewActionKost(User $owner, array $attributes = []): Kost
{
    return Kost::create(array_merge([
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Melati No. 8',
        'city' => 'Bandung',
        'latitude' => '-6.9175000',
        'longitude' => '107.6191000',
        'type' => 'campur',
        'status' => 'menunggu_verifikasi',
    ], $attributes));
}

test('only an active admin holds the review ability', function () {
    $admin = reviewActionUser('admin');
    $inactiveAdmin = reviewActionUser('admin', ['is_active' => false]);
    $customer = reviewActionUser('customer');
    $owner = reviewActionUser('pemilik_kost');

    expect(Gate::forUser($admin)->allows('reviewAsAdmin', Kost::class))->toBeTrue()
        ->and(Gate::forUser($inactiveAdmin)->allows('reviewAsAdmin', Kost::class))->toBeFalse()
        ->and(Gate::forUser($customer)->allows('reviewAsAdmin', Kost::class))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('reviewAsAdmin', Kost::class))->toBeFalse();
});

test('only an admin may decide a verification', function () {
    $admin = reviewActionUser('admin');
    $inactiveAdmin = reviewActionUser('admin', ['is_active' => false]);
    $customer = reviewActionUser('customer');
    $owner = reviewActionUser('pemilik_kost', [
        'whatsapp_number' => '6281234567890',
        'whatsapp_verified_at' => now(),
    ]);
    $kost = reviewActionKost($owner);

    $this->actingAs($customer)
        ->post(route('admin.kosts.approve', $kost))
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(route('admin.kosts.reject', $kost), ['reason' => 'Alasan yang cukup panjang'])
        ->assertForbidden();

    $this->actingAs($inactiveAdmin)
        ->post(route('admin.kosts.suspend', $kost), ['reason' => 'Alasan yang cukup panjang'])
        ->assertForbidden();

    auth()->logout();

    $this->post(route('admin.kosts.approve', $kost))->assertRedirect(route('login'));

    expect($kost->refresh()->status)->toBe('menunggu_verifikasi')
        ->and(Notification::query()->count())->toBe(0)
        ->and($admin->is_active)->toBeTrue();
});

test('an admin decision succeeds and redirects to the detail page', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner);

    $this->actingAs($admin)
        ->post(route('admin.kosts.approve', $kost))
        ->assertRedirect(route('admin.kosts.show', $kost));

    expect($kost->refresh()->status)->toBe('disetujui')
        ->and(Notification::query()->count())->toBe(1);
});

test('approving a pending kost records the reviewer and notifies the owner', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner, ['status_reason' => 'Alasan penolakan lama']);

    $result = app(ApproveKost::class)->handle($kost, $admin);

    expect($result->status)->toBe('disetujui')
        ->and($result->status_reason)->toBeNull()
        ->and($result->reviewed_by)->toBe($admin->id)
        ->and($result->reviewed_at)->not->toBeNull();

    $notification = Notification::query()->sole();

    expect($notification->user_id)->toBe($owner->id)
        ->and($notification->type)->toBe('kost_disetujui')
        ->and($notification->reference_type)->toBe('kost')
        ->and($notification->reference_id)->toBe($kost->id)
        ->and($notification->read_at)->toBeNull()
        ->and($notification->message)->toContain($kost->name);
});

test('rejecting a pending kost stores the reason and notifies the owner', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner);
    $reason = 'Dokumen izin belum lengkap.';

    $result = app(RejectKost::class)->handle($kost, $admin, $reason);

    expect($result->status)->toBe('ditolak')
        ->and($result->status_reason)->toBe($reason)
        ->and($result->reviewed_by)->toBe($admin->id)
        ->and($result->reviewed_at)->not->toBeNull();

    $notification = Notification::query()->sole();

    expect($notification->type)->toBe('kost_ditolak')
        ->and($notification->reference_id)->toBe($kost->id)
        ->and($notification->message)->toContain($reason);
});

test('suspending an approved kost hides it from the public and notifies the owner', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner, ['status' => 'disetujui']);
    $reason = 'Alamat tidak sesuai dengan lokasi sebenarnya.';

    $kost->roomTypes()->create([
        'name' => 'Kamar standar',
        'price_per_month' => 900000,
        'total_rooms' => 4,
        'available_rooms' => 2,
        'status' => 'aktif',
    ]);

    expect(Kost::tampilPublik()->whereKey($kost->id)->exists())->toBeTrue();

    $result = app(SuspendKost::class)->handle($kost, $admin, $reason);

    expect($result->status)->toBe('ditangguhkan')
        ->and($result->status_reason)->toBe($reason)
        ->and(Kost::tampilPublik()->whereKey($kost->id)->exists())->toBeFalse();

    $notification = Notification::query()->sole();

    expect($notification->type)->toBe('kost_ditangguhkan')
        ->and($notification->reference_id)->toBe($kost->id)
        ->and($notification->message)->toContain($reason);
});

test('a decision fails with a reload message when the status already changed', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner, ['status' => 'disetujui']);

    try {
        app(ApproveKost::class)->handle($kost, $admin);
        $this->fail('Approving an already approved kost should fail.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['status'][0] ?? null)
            ->toBe('Status kost sudah berubah. Muat ulang halaman lalu putuskan kembali.');
    }

    expect($kost->refresh()->status)->toBe('disetujui')
        ->and(Notification::query()->count())->toBe(0);
});

test('each action refuses a kost that is not in its origin status', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $reason = 'Alasan yang cukup panjang';

    $cases = [
        [ApproveKost::class, 'disetujui', []],
        [ApproveKost::class, 'ditolak', []],
        [ApproveKost::class, 'ditangguhkan', []],
        [RejectKost::class, 'disetujui', [$reason]],
        [RejectKost::class, 'ditolak', [$reason]],
        [SuspendKost::class, 'menunggu_verifikasi', [$reason]],
        [SuspendKost::class, 'ditolak', [$reason]],
        [SuspendKost::class, 'nonaktif', [$reason]],
    ];

    foreach ($cases as [$actionClass, $status, $arguments]) {
        $kost = reviewActionKost($owner, ['status' => $status]);

        try {
            app($actionClass)->handle($kost, $admin, ...$arguments);
            $this->fail("{$actionClass} accepted a kost with status {$status}.");
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('status');
        }

        expect($kost->refresh()->status)->toBe($status)
            ->and($kost->reviewed_by)->toBeNull()
            ->and(Notification::query()->count())->toBe(0);
    }
});

test('reject and suspend require a reason between ten and five hundred characters', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $invalidReasons = [null, str_repeat('a', 9), str_repeat('a', 501)];

    foreach (['reject' => 'menunggu_verifikasi', 'suspend' => 'disetujui'] as $route => $status) {
        foreach ($invalidReasons as $reason) {
            $kost = reviewActionKost($owner, ['status' => $status]);

            $this->actingAs($admin)
                ->from(route('admin.kosts.show', $kost))
                ->post(
                    route("admin.kosts.{$route}", $kost),
                    $reason === null ? [] : ['reason' => $reason],
                )
                ->assertRedirect(route('admin.kosts.show', $kost))
                ->assertSessionHasErrors('reason');

            expect($kost->refresh()->status)->toBe($status)
                ->and(Notification::query()->count())->toBe(0);
        }
    }
});

test('a valid reason is accepted by both reason-based decisions', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $reason = 'Alasan yang cukup panjang';

    $rejected = reviewActionKost($owner);
    $suspended = reviewActionKost($owner, ['status' => 'disetujui']);

    $this->actingAs($admin)
        ->post(route('admin.kosts.reject', $rejected), ['reason' => $reason])
        ->assertRedirect(route('admin.kosts.show', $rejected));

    $this->actingAs($admin)
        ->post(route('admin.kosts.suspend', $suspended), ['reason' => $reason])
        ->assertRedirect(route('admin.kosts.show', $suspended));

    expect($rejected->refresh()->status)->toBe('ditolak')
        ->and($suspended->refresh()->status)->toBe('ditangguhkan')
        ->and(Notification::query()->count())->toBe(2);
});

test('a decision writes one notification and flashes a toast', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner);

    $response = $this->actingAs($admin)
        ->post(route('admin.kosts.approve', $kost));

    $response->assertRedirect(route('admin.kosts.show', $kost));

    $flash = $response->getSession()->get('inertia.flash_data');

    expect($flash['toast'] ?? null)->toBe([
        'type' => 'success',
        'message' => 'Kost disetujui dan sudah tampil kepada publik.',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.kosts.show', $kost))
        ->post(route('admin.kosts.approve', $kost))
        ->assertSessionHasErrors('status');

    expect(Notification::query()->count())->toBe(1);
});

test('a failed notification write rolls back the status change', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner);

    Notification::creating(function (): void {
        throw new RuntimeException('Notification write failed.');
    });

    $this->actingAs($admin);

    expect(fn () => $this->withoutExceptionHandling()
        ->post(route('admin.kosts.approve', $kost)))
        ->toThrow(RuntimeException::class);

    expect($kost->refresh()->status)->toBe('menunggu_verifikasi')
        ->and($kost->reviewed_by)->toBeNull()
        ->and(Notification::query()->count())->toBe(0);
});

test('decision routes only accept post', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner);

    foreach (['approve', 'reject', 'suspend'] as $route) {
        $this->actingAs($admin)
            ->get(route("admin.kosts.{$route}", $kost))
            ->assertStatus(405);

        $this->actingAs($admin)
            ->put(route("admin.kosts.{$route}", $kost))
            ->assertStatus(405);

        $this->actingAs($admin)
            ->delete(route("admin.kosts.{$route}", $kost))
            ->assertStatus(405);
    }

    expect($kost->refresh()->status)->toBe('menunggu_verifikasi')
        ->and(Notification::query()->count())->toBe(0);
});

test('the detail page carries the identity the decision control needs', function () {
    $admin = reviewActionUser('admin');
    $owner = reviewActionUser('pemilik_kost');
    $kost = reviewActionKost($owner);

    $this->actingAs($admin)
        ->get(route('admin.kosts.show', $kost))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kost.id', $kost->id)
            ->where('kost.name', 'Kost Melati')
            ->where('kost.status', 'menunggu_verifikasi'));
});
