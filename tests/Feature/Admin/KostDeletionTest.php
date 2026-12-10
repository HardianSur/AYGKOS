<?php

use App\Models\Kost;
use App\Models\KostDocument;
use App\Models\Notification;
use App\Models\Photo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function deletionReviewUser(string $role, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $role)->value('id'),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function deletionReviewKost(User $owner, array $attributes = []): Kost
{
    $attributes = array_merge([
        'owner_id' => $owner->id,
        'name' => 'Kost Hapus Admin',
        'address' => 'Jl. Hapus No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
        'status' => 'disetujui',
    ], $attributes);

    if (($attributes['deletion_requested_at'] ?? null) !== null
        && ! array_key_exists('deletion_request_id', $attributes)) {
        $attributes['deletion_request_id'] = (string) Str::uuid();
    }

    return Kost::create($attributes);
}

test('admin has no direct deletion route without an owner request', function () {
    $admin = deletionReviewUser('admin');
    $owner = deletionReviewUser('pemilik_kost');
    $kost = deletionReviewKost($owner);

    expect(Route::has('admin.kosts.destroy'))->toBeFalse();

    $this->actingAs($admin)
        ->delete('/admin/kosts/'.$kost->id)
        ->assertMethodNotAllowed();

    expect(DB::table('kosts')->where('id', $kost->id)->exists())->toBeTrue()
        ->and(Notification::query()->count())->toBe(0);
});

test('admin cannot approve a kost without a waiting deletion request', function () {
    $admin = deletionReviewUser('admin');
    $owner = deletionReviewUser('pemilik_kost');
    $kost = deletionReviewKost($owner);

    $this->actingAs($admin)
        ->post(route('admin.kosts.deletion.approve', $kost), [
            'deletion_request_id' => '00000000-0000-0000-0000-000000000000',
        ])
        ->assertSessionHasErrors('deletion_requested_at');

    expect(DB::table('kosts')->where('id', $kost->id)->exists())->toBeTrue()
        ->and(Notification::query()->count())->toBe(0);
});

test('admin approval deletes a pending kost and its files and notifies the owner once', function () {
    $admin = deletionReviewUser('admin');
    $owner = deletionReviewUser('pemilik_kost');
    $kost = deletionReviewKost($owner, [
        'deletion_requested_at' => now(),
        'deletion_reason' => 'Pemilik tidak mengelola kost ini lagi.',
    ]);
    $photoPath = 'kosts/approval-hapus.webp';
    $documentPath = 'kost-documents/approval-hapus.pdf';
    Storage::disk('public')->put($photoPath, 'foto');
    Storage::disk('local')->put($documentPath, 'dokumen');
    Photo::create([
        'kost_id' => $kost->id,
        'category' => 'bangunan',
        'photo_path' => $photoPath,
        'sort_order' => 0,
        'is_primary' => true,
    ]);
    KostDocument::create([
        'kost_id' => $kost->id,
        'type' => 'nib',
        'file_path' => $documentPath,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.kosts.deletion.approve', $kost), [
            'deletion_request_id' => $kost->deletion_request_id,
        ])
        ->assertRedirect(route('admin.kosts.index'));

    expect(DB::table('kosts')->where('id', $kost->id)->exists())->toBeFalse()
        ->and(DB::table('photos')->where('kost_id', $kost->id)->count())->toBe(0)
        ->and(DB::table('kost_documents')->where('kost_id', $kost->id)->count())->toBe(0)
        ->and(Storage::disk('public')->exists($photoPath))->toBeFalse()
        ->and(Storage::disk('local')->exists($documentPath))->toBeFalse()
        ->and(Notification::query()->count())->toBe(1);

    $notification = Notification::query()->sole();

    expect($notification->user_id)->toBe($owner->id)
        ->and($notification->type)->toBe('kost_dihapus')
        ->and($notification->reference_type)->toBe('kost')
        ->and($notification->reference_id)->toBe($kost->id)
        ->and($notification->read_at)->toBeNull()
        ->and($notification->message)->toContain($kost->name);

    $this->actingAs($admin)
        ->post(route('admin.kosts.deletion.approve', $kost->id))
        ->assertNotFound();

    expect(Notification::query()->count())->toBe(1);
});

test('admin rejection clears the request, saves its reason, and restores owner management', function () {
    $admin = deletionReviewUser('admin');
    $owner = deletionReviewUser('pemilik_kost', [
        'whatsapp_number' => '6281234567890',
        'whatsapp_verified_at' => now(),
    ]);
    $kost = deletionReviewKost($owner, [
        'deletion_requested_at' => now(),
        'deletion_reason' => 'Tidak lagi menyewakan kamar.',
    ]);
    $reason = 'Kost masih memiliki penghuni aktif.';

    $this->actingAs($admin)
        ->post(route('admin.kosts.deletion.reject', $kost), [
            'deletion_request_id' => $kost->deletion_request_id,
            'reason' => $reason,
        ])
        ->assertRedirect(route('admin.kosts.show', $kost));

    $kost->refresh();

    expect($kost->status)->toBe('disetujui')
        ->and($kost->deletion_requested_at)->toBeNull()
        ->and($kost->deletion_reason)->toBeNull()
        ->and($kost->deletion_rejection_reason)->toBe($reason)
        ->and(Gate::forUser($owner)->allows('update', $kost))->toBeTrue();

    $notification = Notification::query()->sole();

    expect($notification->user_id)->toBe($owner->id)
        ->and($notification->type)->toBe('permintaan_hapus_ditolak')
        ->and($notification->reference_type)->toBe('kost')
        ->and($notification->reference_id)->toBe($kost->id)
        ->and($notification->read_at)->toBeNull()
        ->and($notification->message)->toContain($kost->name)
        ->toContain($reason);
});

test('admin rejection requires a reason between 10 and 500 characters', function (string $reason) {
    $admin = deletionReviewUser('admin');
    $owner = deletionReviewUser('pemilik_kost');
    $kost = deletionReviewKost($owner, ['deletion_requested_at' => now()]);

    $this->actingAs($admin)
        ->post(route('admin.kosts.deletion.reject', $kost), [
            'deletion_request_id' => $kost->deletion_request_id,
            'reason' => $reason,
        ])
        ->assertSessionHasErrors('reason');

    expect($kost->fresh()->deletion_requested_at)->not->toBeNull()
        ->and($kost->fresh()->deletion_rejection_reason)->toBeNull()
        ->and(Notification::query()->count())->toBe(0);
})->with([
    'missing reason' => '',
    'too long' => str_repeat('x', 501),
]);
