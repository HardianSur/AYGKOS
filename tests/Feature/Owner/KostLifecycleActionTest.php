<?php

use App\Actions\Kost\ActivateKost;
use App\Actions\Kost\CancelKostDeletion;
use App\Actions\Kost\DeactivateKost;
use App\Actions\Kost\DeleteKost;
use App\Actions\Kost\RequestKostDeletion;
use App\Actions\Kost\ResubmitKost;
use App\Actions\Kost\UpdateKost;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\Kost;
use App\Models\Notification;
use App\Models\Photo;
use App\Models\Role;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function lifecycleActionOwner(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', 'pemilik_kost')->value('id'),
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function lifecycleActionKost(User $owner, array $attributes = []): Kost
{
    return Kost::create(array_merge([
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Melati No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
        'status' => 'disetujui',
    ], $attributes));
}

it('deactivates an approved kost and activates an inactive kost', function () {
    $owner = lifecycleActionOwner();
    $approved = lifecycleActionKost($owner);
    $inactive = lifecycleActionKost($owner, [
        'name' => 'Kost Nonaktif',
        'status' => 'nonaktif',
    ]);

    expect(app(DeactivateKost::class)->handle($approved)->status)->toBe('nonaktif')
        ->and(app(ActivateKost::class)->handle($inactive)->status)->toBe('disetujui');
});

it('rejects activation and deactivation when the current status is not eligible', function (string $status) {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, ['status' => $status]);

    expect(fn () => app(DeactivateKost::class)->handle($kost))
        ->toThrow(ValidationException::class);

    expect(fn () => app(ActivateKost::class)->handle($kost))
        ->toThrow(ValidationException::class);

    expect($kost->fresh()->status)->toBe($status);
})->with([
    'suspended' => 'ditangguhkan',
    'pending verification' => 'menunggu_verifikasi',
    'rejected' => 'ditolak',
]);

it('does not let a second activation overwrite the first conditional transition', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, ['status' => 'nonaktif']);
    $staleKost = Kost::query()->findOrFail($kost->id);

    app(ActivateKost::class)->handle($kost);

    expect(fn () => app(ActivateKost::class)->handle($staleKost))
        ->toThrow(ValidationException::class)
        ->and($kost->fresh()->status)->toBe('disetujui');
});

it('does not let a second deactivation overwrite the first conditional transition', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner);
    $staleKost = Kost::query()->findOrFail($kost->id);

    app(DeactivateKost::class)->handle($kost);

    expect(fn () => app(DeactivateKost::class)->handle($staleKost))
        ->toThrow(ValidationException::class)
        ->and($kost->fresh()->status)->toBe('nonaktif');
});

it('lets the owner deactivate and reactivate a kost through the status route', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner);

    $this->actingAs($owner)
        ->patch(route('owner.kosts.status', $kost), ['status' => 'nonaktif'])
        ->assertRedirect(route('owner.kosts.index'));

    expect($kost->fresh()->status)->toBe('nonaktif');

    $this->actingAs($owner)
        ->patch(route('owner.kosts.status', $kost), ['status' => 'disetujui'])
        ->assertRedirect(route('owner.kosts.index'));

    expect($kost->fresh()->status)->toBe('disetujui');
});

it('forbids an owner from changing another owner\'s kost status', function () {
    $owner = lifecycleActionOwner();
    $other = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner);

    $this->actingAs($other)
        ->patch(route('owner.kosts.status', $kost), ['status' => 'nonaktif'])
        ->assertForbidden();

    expect($kost->fresh()->status)->toBe('disetujui');
});

it('resubmits a rejected kost, clears review data, and notifies active admins', function () {
    $admin = User::factory()->create([
        'role_id' => Role::where('name', 'admin')->value('id'),
    ]);
    User::factory()->create([
        'role_id' => Role::where('name', 'admin')->value('id'),
        'is_active' => false,
    ]);
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, [
        'status' => 'ditolak',
        'status_reason' => 'Dokumen perlu diperbaiki.',
        'reviewed_by' => $admin->id,
        'reviewed_at' => now()->subDay(),
    ]);

    $result = app(ResubmitKost::class)->handle($kost);

    expect($result->status)->toBe('menunggu_verifikasi')
        ->and($result->status_reason)->toBeNull()
        ->and($result->reviewed_by)->toBeNull()
        ->and($result->reviewed_at)->toBeNull()
        ->and(Notification::query()->count())->toBe(1);

    $notification = Notification::query()->sole();

    expect($notification->user_id)->toBe($admin->id)
        ->and($notification->type)->toBe('pengajuan_kost')
        ->and($notification->reference_type)->toBe('kost')
        ->and($notification->reference_id)->toBe($kost->id)
        ->and($notification->read_at)->toBeNull()
        ->and($notification->message)->toContain($kost->name);
});

it('rejects resubmitting a kost that is not rejected', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, ['status' => 'disetujui']);

    expect(fn () => app(ResubmitKost::class)->handle($kost))
        ->toThrow(ValidationException::class);

    expect($kost->fresh()->status)->toBe('disetujui')
        ->and(Notification::query()->count())->toBe(0);
});

it('allows the owner to resubmit a rejected kost through its route', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, [
        'status' => 'ditolak',
        'status_reason' => 'Foto kurang jelas.',
    ]);

    $this->actingAs($owner)
        ->post(route('owner.kosts.resubmit', $kost))
        ->assertRedirect(route('owner.kosts.index'));

    expect($kost->fresh()->status)->toBe('menunggu_verifikasi')
        ->and(Notification::query()->count())->toBe(0);
});

it('records and cancels deletion requests for approved and suspended kosts', function (string $status) {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, [
        'status' => $status,
        'deletion_rejection_reason' => 'Alasan penolakan lama.',
    ]);
    $reason = 'Pemilik tidak lagi mengelola kost ini.';

    $requested = app(RequestKostDeletion::class)->handle($kost, $reason);

    expect($requested->status)->toBe($status)
        ->and($requested->deletion_requested_at)->not->toBeNull()
        ->and($requested->deletion_reason)->toBe($reason)
        ->and($requested->deletion_rejection_reason)->toBeNull();

    $cancelled = app(CancelKostDeletion::class)->handle($kost);

    expect($cancelled->deletion_requested_at)->toBeNull()
        ->and($cancelled->deletion_reason)->toBeNull()
        ->and($cancelled->deletion_rejection_reason)->toBeNull();
})->with([
    'approved' => 'disetujui',
    'suspended' => 'ditangguhkan',
]);

it('notifies active admins when a deletion request includes an optional reason', function (?string $reason, string $expectedMessage) {
    $admin = User::factory()->create([
        'role_id' => Role::where('name', 'admin')->value('id'),
    ]);
    User::factory()->create([
        'role_id' => Role::where('name', 'admin')->value('id'),
        'is_active' => false,
    ]);
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner);

    app(RequestKostDeletion::class)->handle($kost, $reason);

    $notification = Notification::query()->sole();

    expect($notification->user_id)->toBe($admin->id)
        ->and($notification->type)->toBe('permintaan_hapus_kost')
        ->and($notification->message)->toBe($expectedMessage)
        ->and($notification->reference_type)->toBe('kost')
        ->and($notification->reference_id)->toBe($kost->id)
        ->and($notification->read_at)->toBeNull();
})->with([
    'with reason' => [
        'Pemilik tidak lagi mengelola kost ini.',
        'Permintaan hapus kost "Kost Melati" diajukan. Alasan: Pemilik tidak lagi mengelola kost ini.',
    ],
    'without reason' => [
        null,
        'Permintaan hapus kost "Kost Melati" diajukan.',
    ],
]);

it('rejects deletion requests for statuses outside approved and suspended', function (string $status) {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, ['status' => $status]);

    expect(fn () => app(RequestKostDeletion::class)->handle($kost, 'Alasan penghapusan.'))
        ->toThrow(ValidationException::class);

    expect($kost->fresh()->deletion_requested_at)->toBeNull();
})->with([
    'inactive' => 'nonaktif',
    'pending verification' => 'menunggu_verifikasi',
    'rejected' => 'ditolak',
]);

it('does not replace a deletion request that is already waiting', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, [
        'deletion_requested_at' => now(),
        'deletion_reason' => 'Permintaan pertama.',
    ]);

    expect(fn () => app(RequestKostDeletion::class)->handle($kost, 'Permintaan kedua.'))
        ->toThrow(ValidationException::class);

    expect($kost->fresh()->deletion_reason)->toBe('Permintaan pertama.');
});

it('freezes edits, activation, deactivation, and resubmission while deletion is pending', function () {
    $owner = lifecycleActionOwner();
    $approved = lifecycleActionKost($owner, [
        'deletion_requested_at' => now(),
        'deletion_reason' => 'Permintaan menunggu.',
    ]);
    $inactive = lifecycleActionKost($owner, [
        'name' => 'Kost Nonaktif Menunggu Hapus',
        'status' => 'nonaktif',
        'deletion_requested_at' => now(),
        'deletion_reason' => 'Permintaan menunggu.',
    ]);
    $rejected = lifecycleActionKost($owner, [
        'name' => 'Kost Ditolak Menunggu Hapus',
        'status' => 'ditolak',
        'deletion_requested_at' => now(),
        'deletion_reason' => 'Permintaan menunggu.',
    ]);

    expect(fn () => app(UpdateKost::class)->handle($approved, [
        'name' => 'Nama baru',
        'type' => 'putri',
        'description' => 'Deskripsi baru',
        'facilities' => [],
        'rules' => [],
        'photos' => [],
        'remove_photos' => [],
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(DeactivateKost::class)->handle($approved))
        ->toThrow(ValidationException::class);

    expect(fn () => app(ActivateKost::class)->handle($inactive))
        ->toThrow(ValidationException::class);

    expect(fn () => app(ResubmitKost::class)->handle($rejected))
        ->toThrow(ValidationException::class);

    expect($approved->fresh()->name)->toBe('Kost Melati')
        ->and($approved->fresh()->status)->toBe('disetujui')
        ->and($inactive->fresh()->status)->toBe('nonaktif')
        ->and($rejected->fresh()->status)->toBe('ditolak')
        ->and($approved->fresh()->deletion_reason)->toBe('Permintaan menunggu.')
        ->and(Notification::query()->count())->toBe(0);
});

it('permanently deletes a rejected kost through the owner route', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, ['status' => 'ditolak']);

    $this->actingAs($owner)
        ->delete(route('owner.kosts.destroy', $kost))
        ->assertRedirect(route('owner.kosts.index'));

    expect(DB::table('kosts')->where('id', $kost->id)->exists())->toBeFalse();
});

it('forbids direct deletion of approved and suspended kosts', function (string $status) {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, ['status' => $status]);

    $this->actingAs($owner)
        ->delete(route('owner.kosts.destroy', $kost))
        ->assertForbidden();

    expect(DB::table('kosts')->where('id', $kost->id)->exists())->toBeTrue();
})->with([
    'approved' => 'disetujui',
    'suspended' => 'ditangguhkan',
]);

it('does not expose kost documents through an unsigned storage URL', function () {
    Storage::disk('local')->put('kost-documents/privat-nib.pdf', 'isi dokumen');

    $this->get('/storage/kost-documents/privat-nib.pdf')->assertForbidden();
});

it('lets the kost owner request and cancel deletion through the routes', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, ['status' => 'ditangguhkan']);

    $this->actingAs($owner)
        ->post(route('owner.kosts.deletion.request', $kost), [
            'reason' => 'Kost akan dikelola pihak lain.',
        ])
        ->assertRedirect(route('owner.kosts.index'));

    expect($kost->fresh()->deletion_reason)->toBe('Kost akan dikelola pihak lain.')
        ->and($kost->fresh()->deletion_requested_at)->not->toBeNull();

    $this->actingAs($owner)
        ->delete(route('owner.kosts.deletion.cancel', $kost))
        ->assertRedirect(route('owner.kosts.index'));

    expect($kost->fresh()->deletion_requested_at)->toBeNull()
        ->and($kost->fresh()->deletion_reason)->toBeNull();
});

it('validates an optional deletion reason at the 500 character limit', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner);

    $this->actingAs($owner)
        ->post(route('owner.kosts.deletion.request', $kost), [
            'reason' => str_repeat('a', 501),
        ])
        ->assertSessionHasErrors('reason');

    expect($kost->fresh()->deletion_requested_at)->toBeNull();
});

it('keeps complaints and historical notifications when a kost is permanently deleted', function () {
    $owner = lifecycleActionOwner();
    $customer = User::factory()->create([
        'role_id' => Role::where('name', 'customer')->value('id'),
    ]);
    $kost = lifecycleActionKost($owner, ['status' => 'ditolak']);
    $complaint = Complaint::create([
        'user_id' => $customer->id,
        'kost_id' => $kost->id,
        'category' => 'laporan_kost',
        'title' => 'Laporan untuk kost ini',
        'description' => 'Informasi pada profil kost perlu diperiksa.',
        'status' => 'selesai',
    ]);
    $notification = Notification::create([
        'user_id' => $owner->id,
        'type' => 'kost_ditangguhkan',
        'message' => 'Kost ditangguhkan.',
        'reference_type' => 'kost',
        'reference_id' => $kost->id,
    ]);

    app(DeleteKost::class)->handle($kost);

    expect($complaint->fresh()->kost_id)->toBeNull()
        ->and($complaint->fresh()->exists)->toBeTrue()
        ->and($notification->fresh()->exists)->toBeTrue()
        ->and($notification->fresh()->reference_id)->toBe($kost->id);
});

it('permanently deletes a kost and its dependent rows and files', function () {
    $owner = lifecycleActionOwner();
    $kost = lifecycleActionKost($owner, ['status' => 'ditolak']);
    $facility = Facility::create(['name' => 'Fasilitas hapus', 'scope' => 'umum', 'icon' => 'wifi']);
    $rule = Rule::create(['name' => 'Aturan hapus', 'scope' => 'kost', 'icon' => 'ban']);
    $kost->facilities()->attach($facility->id);
    $kost->kostRules()->attach($rule->id);

    $kostPhotoPath = 'kosts/hapus-kost.webp';
    $roomPhotoPath = 'kosts/hapus-kamar.webp';
    $documentPath = 'kost-documents/hapus-nib.pdf';
    Storage::disk('public')->put($kostPhotoPath, 'foto kost');
    Storage::disk('public')->put($roomPhotoPath, 'foto kamar');
    Storage::disk('local')->put($documentPath, 'dokumen');

    Photo::create([
        'kost_id' => $kost->id,
        'category' => 'bangunan',
        'photo_path' => $kostPhotoPath,
        'sort_order' => 0,
        'is_primary' => true,
    ]);
    $kost->documents()->create(['type' => 'nib', 'file_path' => $documentPath]);

    $roomType = $kost->roomTypes()->create([
        'name' => 'Kamar yang sudah dihapus lunak',
        'price_per_month' => 1000000,
        'total_rooms' => 2,
        'available_rooms' => 1,
        'status' => 'nonaktif',
    ]);
    Photo::create([
        'kost_id' => $kost->id,
        'room_type_id' => $roomType->id,
        'category' => 'kamar',
        'photo_path' => $roomPhotoPath,
        'sort_order' => 0,
        'is_primary' => true,
    ]);
    $roomType->delete();

    app(DeleteKost::class)->handle($kost);

    expect(DB::table('kosts')->where('id', $kost->id)->exists())->toBeFalse()
        ->and(DB::table('room_types')->where('id', $roomType->id)->exists())->toBeFalse()
        ->and(DB::table('photos')->where('kost_id', $kost->id)->count())->toBe(0)
        ->and(DB::table('kost_documents')->where('kost_id', $kost->id)->count())->toBe(0)
        ->and(DB::table('kost_facilities')->where('kost_id', $kost->id)->count())->toBe(0)
        ->and(DB::table('kost_rules')->where('kost_id', $kost->id)->count())->toBe(0)
        ->and(Storage::disk('public')->exists($kostPhotoPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($roomPhotoPath))->toBeFalse()
        ->and(Storage::disk('local')->exists($documentPath))->toBeFalse();
});
