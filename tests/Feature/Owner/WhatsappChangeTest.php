<?php

use App\Contracts\OtpSender;
use App\Models\Role;
use App\Models\User;
use App\Models\WhatsappVerification;
use App\Services\Otp\OtpResult;
use App\Services\Otp\OtpService;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 * @return array{0: User, 1: OtpService, 2: callable(): array<int, array{number: string, code: string}>}
 */
function changeFixture(array $attributes = []): array
{
    $sends = [];

    $user = User::factory()->create(array_merge([
        'role_id' => Role::where('name', 'pemilik_kost')->value('id'),
        'whatsapp_number' => '6281234567890',
        'whatsapp_verified_at' => now(),
    ], $attributes));

    test()->mock(OtpSender::class, function ($mock) use (&$sends): void {
        $mock->shouldReceive('send')
            ->andReturnUsing(function (string $number, string $code) use (&$sends): void {
                $sends[] = ['number' => $number, 'code' => $code];
            });
    });

    return [
        $user,
        app(OtpService::class),
        function () use (&$sends): array {
            return $sends;
        },
    ];
}

test('pendingNumber mengembalikan nomor baru untuk akun terverifikasi', function () {
    [$user, $service] = changeFixture();

    $service->issue($user, '6281299998888');

    expect($service->pendingNumber($user))->toBe('6281299998888');
});

test('pendingNumber mengembalikan nomor tujuan untuk akun belum terverifikasi', function () {
    [$user, $service] = changeFixture(['whatsapp_verified_at' => null]);

    $service->issue($user, '6281234567890');

    expect($service->pendingNumber($user))->toBe('6281234567890');
});

test('pendingNumber kosong bila tidak ada baris verifikasi aktif', function () {
    [$user, $service] = changeFixture();

    expect($service->pendingNumber($user))->toBeNull();
});

test('verifikasi menukar nomor tujuan dan memperbarui waktu verifikasi', function () {
    [$user, $service, $sends] = changeFixture();

    $service->issue($user, '6281299998888');

    $result = $service->verify($user, $sends()[0]['code']);
    $user->refresh();

    expect($result)->toBe(OtpResult::Verified)
        ->and($user->whatsapp_number)->toBe('6281299998888')
        ->and($user->whatsapp_verified_at)->not->toBeNull()
        ->and(WhatsappVerification::sole()->consumed_at)->not->toBeNull();
});

test('kode salah tidak menukar nomor lama', function () {
    [$user, $service, $sends] = changeFixture();

    $service->issue($user, '6281299998888');

    $wrong = $sends()[0]['code'] === '000000' ? '111111' : '000000';

    expect($service->verify($user, $wrong))->toBe(OtpResult::Invalid)
        ->and($user->fresh()->whatsapp_number)->toBe('6281234567890')
        ->and(WhatsappVerification::sole()->consumed_at)->toBeNull();
});

test('nomor yang sudah dipakai akun lain ditolak saat verifikasi', function () {
    User::factory()->create(['whatsapp_number' => '6281299998888']);

    [$user, $service, $sends] = changeFixture();

    $service->issue($user, '6281299998888');

    $result = $service->verify($user, $sends()[0]['code']);
    $user->refresh();

    expect($result)->toBe(OtpResult::NumberTaken)
        ->and($user->whatsapp_number)->toBe('6281234567890')
        ->and($user->whatsapp_verified_at)->not->toBeNull()
        ->and(WhatsappVerification::sole()->consumed_at)->toBeNull();
});

test('permintaan perubahan mengirim kode ke nomor baru tanpa mengganti nomor lama', function () {
    [$user, , $sends] = changeFixture();

    $response = $this->actingAs($user)->post(route('profile.whatsapp'), [
        'whatsapp_number' => '0812-9999-8888',
    ]);

    $response->assertRedirect(route('verification.whatsapp.notice'))
        ->assertSessionHas('whatsapp.change', true);

    expect($sends()[0]['number'])->toBe('6281299998888')
        ->and($user->fresh()->whatsapp_number)->toBe('6281234567890')
        ->and($user->fresh()->whatsapp_verified_at)->not->toBeNull()
        ->and(WhatsappVerification::sole()->target_number)->toBe('6281299998888');
});

test('nomor baru yang sama dengan nomor sekarang ditolak', function () {
    [$user] = changeFixture();

    $response = $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('profile.whatsapp'), [
            'whatsapp_number' => '0812-3456-7890',
        ]);

    $response->assertSessionHasErrors('whatsapp_number');

    expect(WhatsappVerification::count())->toBe(0)
        ->and($user->fresh()->whatsapp_number)->toBe('6281234567890');
});

test('nomor baru yang sudah dipakai akun lain ditolak', function () {
    User::factory()->create(['whatsapp_number' => '6281299998888']);

    [$user] = changeFixture();

    $response = $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('profile.whatsapp'), [
            'whatsapp_number' => '0812-9999-8888',
        ]);

    $response->assertSessionHasErrors('whatsapp_number');

    expect(WhatsappVerification::count())->toBe(0)
        ->and($user->fresh()->whatsapp_number)->toBe('6281234567890');
});

test('format nomor baru yang tidak sah ditolak', function () {
    [$user] = changeFixture();

    $response = $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('profile.whatsapp'), [
            'whatsapp_number' => '12345',
        ]);

    $response->assertSessionHasErrors('whatsapp_number');

    expect(WhatsappVerification::count())->toBe(0);
});

test('permintaan perubahan saat cooldown menampilkan sisa waktu tunggu', function () {
    [$user, $service] = changeFixture();

    $service->issue($user, '6281234567890');

    $response = $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('profile.whatsapp'), [
            'whatsapp_number' => '6281299998888',
        ]);

    $response->assertSessionHasErrors('whatsapp_number');

    expect(session('errors')->first('whatsapp_number'))->toContain('Tunggu')
        ->and(WhatsappVerification::count())->toBe(1);
});

test('tamu tidak dapat mengajukan perubahan nomor', function () {
    $this->post(route('profile.whatsapp'), ['whatsapp_number' => '6281299998888'])
        ->assertRedirect(route('login'));
});

test('customer dan admin tidak dapat mengajukan perubahan nomor', function (string $role) {
    $user = User::factory()->create([
        'role_id' => Role::where('name', $role)->value('id'),
    ]);

    $this->actingAs($user)
        ->post(route('profile.whatsapp'), ['whatsapp_number' => '6281299998888'])
        ->assertForbidden();
})->with(['customer', 'admin']);

test('halaman verifikasi menampilkan nomor baru yang tertunda', function () {
    [$user, $service] = changeFixture();

    $service->issue($user, '6281299998888');

    $this->actingAs($user)
        ->get(route('verification.whatsapp.notice'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/verify-whatsapp')
            ->where('whatsappNumber', '6281****888')
            ->where('changingNumber', true));
});

test('kirim ulang mengirim kode ke nomor tertunda', function () {
    [$user, $service, $sends] = changeFixture();

    $service->issue($user, '6281299998888');
    $this->travel(61)->seconds();

    $this->actingAs($user)
        ->post(route('verification.whatsapp.send'))
        ->assertSessionHas('status', trans('verification.code_sent'));

    $sent = $sends();

    expect($sent)->toHaveCount(2)
        ->and($sent[1]['number'])->toBe('6281299998888')
        ->and(WhatsappVerification::whereNull('consumed_at')->sole()->target_number)->toBe('6281299998888');
});

test('kirim ulang ditolak bila tidak ada nomor tertunda', function () {
    [$user] = changeFixture();

    $this->actingAs($user)
        ->post(route('verification.whatsapp.send'))
        ->assertSessionHasErrors([
            'resend' => trans('verification.missing_pending_number'),
        ]);
});

test('verifikasi perubahan nomor kembali ke halaman profil dan menukar nomor', function () {
    [$user, , $sends] = changeFixture();

    $this->actingAs($user)->post(route('profile.whatsapp'), [
        'whatsapp_number' => '6281299998888',
    ]);

    $code = $sends()[0]['code'];

    $this->post(route('verification.whatsapp.store'), ['code' => $code])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->whatsapp_number)->toBe('6281299998888')
        ->and($user->fresh()->whatsapp_verified_at)->not->toBeNull()
        ->and(session('whatsapp.change'))->toBeNull();
});

test('halaman profil menampilkan nomor yang menunggu verifikasi', function () {
    [$user, $service] = changeFixture();

    $service->issue($user, '6281299998888');

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('pendingWhatsappNumber', '6281299998888'));
});
