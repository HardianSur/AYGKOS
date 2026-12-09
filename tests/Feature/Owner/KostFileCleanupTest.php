<?php

use App\Actions\Kost\CleanupKostFile;
use App\Actions\Kost\DeleteKost;
use App\Models\Kost;
use App\Models\KostFileCleanup;
use App\Models\Photo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

function cleanupOwner(): User
{
    return User::factory()->create([
        'role_id' => Role::where('name', 'pemilik_kost')->value('id'),
    ]);
}

function cleanupKost(User $owner): Kost
{
    return Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost Cleanup',
        'address' => 'Jl. Cleanup No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
        'status' => 'ditolak',
    ]);
}

it('keeps a durable cleanup intent when the process stops after commit', function () {
    $kost = cleanupKost(cleanupOwner());
    $path = 'kosts/crash.webp';
    Storage::disk('public')->put($path, 'foto');
    Photo::create([
        'kost_id' => $kost->id,
        'category' => 'bangunan',
        'photo_path' => $path,
        'sort_order' => 0,
        'is_primary' => true,
    ]);

    $deleted = app(DeleteKost::class)->handle($kost, cleanupFiles: false);

    expect(DB::table('kosts')->where('id', $kost->id)->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists($path))->toBeTrue()
        ->and(KostFileCleanup::query()->whereKey($deleted['cleanup_ids'][0])->value('path'))->toBe($path);
});

it('retries a failed deletion and then marks the file clean', function () {
    $cleanup = KostFileCleanup::create([
        'disk' => 'public',
        'path' => 'kosts/retry.webp',
    ]);
    $disk = Mockery::mock();
    $disk->shouldReceive('exists')->with('kosts/retry.webp')->andReturn(true, false);
    $disk->shouldReceive('delete')->once()->with('kosts/retry.webp')->andReturn(false);
    Storage::shouldReceive('disk')->with('public')->andReturn($disk);

    expect(app(CleanupKostFile::class)->handle($cleanup))->toBeFalse()
        ->and($cleanup->fresh()->attempts)->toBe(1)
        ->and(app(CleanupKostFile::class)->handle($cleanup))->toBeTrue()
        ->and($cleanup->fresh()->cleaned_at)->not->toBeNull();
});

it('treats an already deleted file as successfully cleaned', function () {
    $cleanup = KostFileCleanup::create([
        'disk' => 'public',
        'path' => 'kosts/already-gone.webp',
    ]);

    expect(app(CleanupKostFile::class)->handle($cleanup))->toBeTrue()
        ->and($cleanup->fresh()->cleaned_at)->not->toBeNull()
        ->and($cleanup->fresh()->attempts)->toBe(0);
});

it('recovers a cleanup intent without loading the deleted kost', function () {
    $cleanup = KostFileCleanup::create([
        'kost_id' => '00000000-0000-0000-0000-000000000000',
        'disk' => 'local',
        'path' => 'kost-documents/orphan.pdf',
    ]);

    expect(DB::table('kosts')->where('id', $cleanup->kost_id)->exists())->toBeFalse()
        ->and(app(CleanupKostFile::class)->handle($cleanup))->toBeTrue()
        ->and($cleanup->fresh()->cleaned_at)->not->toBeNull();
});
