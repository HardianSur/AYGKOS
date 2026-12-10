<?php

use App\Actions\Notification\NotifyAdmins;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

function notifyAdminUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

test('notify admins writes one notification for each active admin and super admin only', function () {
    $admin = notifyAdminUser('admin');
    $superAdmin = notifyAdminUser('super_admin');
    notifyAdminUser('admin', ['is_active' => false]);
    $owner = notifyAdminUser('pemilik_kost', [
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ]);
    $customer = notifyAdminUser('customer');
    $referenceId = (string) Str::uuid();

    $result = app(NotifyAdmins::class)->handle(
        'pengajuan_kost',
        'Kost Melati menunggu verifikasi.',
        'kost',
        $referenceId,
    );

    expect($result)->toHaveCount(2)
        ->and(Notification::query()->count())->toBe(2)
        ->and($admin->notifications()->count())->toBe(1)
        ->and($superAdmin->notifications()->count())->toBe(1)
        ->and($owner->notifications()->count())->toBe(0)
        ->and($customer->notifications()->count())->toBe(0);

    $notification = $admin->notifications()->firstOrFail();

    expect($notification->type)->toBe('pengajuan_kost')
        ->and($notification->message)->toBe('Kost Melati menunggu verifikasi.')
        ->and($notification->reference_type)->toBe('kost')
        ->and($notification->reference_id)->toBe($referenceId)
        ->and($notification->read_at)->toBeNull();
});

test('a notification write failure rolls back the caller transaction', function () {
    notifyAdminUser('admin');

    Notification::creating(function (): void {
        throw new RuntimeException('Gagal menulis notifikasi.');
    });

    expect(fn () => DB::transaction(function (): void {
        app(NotifyAdmins::class)->handle('pengajuan_kost', 'Kost gagal.', 'kost', (string) Str::uuid());

        throw new RuntimeException('Transaksi seharusnya dibatalkan.');
    }))->toThrow(RuntimeException::class);

    expect(Notification::query()->count())->toBe(0);
});
