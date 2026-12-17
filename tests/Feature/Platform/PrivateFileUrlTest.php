<?php

use App\Support\PrivateFileUrl;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

it('membentuk URL bertanda tangan dengan masa berlaku', function () {
    $url = PrivateFileUrl::for('documents/ktp.pdf');

    expect($url)
        ->toContain('/storage/documents/ktp.pdf')
        ->toContain('signature=')
        ->toContain('expires=');
});

it('memakai temporary URL object storage dengan masa berlaku sepuluh menit', function () {
    $now = $this->freezeTime();
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('providesTemporaryUrls')->once()->andReturnTrue();
    $disk->shouldReceive('temporaryUrl')
        ->once()
        ->with('documents/ktp.pdf', Mockery::on(
            fn (mixed $expiresAt): bool => $expiresAt instanceof DateTimeInterface
                && $expiresAt->getTimestamp() === $now->copy()->addMinutes(10)->getTimestamp(),
        ))
        ->andReturn('https://storage.example.test/private/documents/ktp.pdf?signature=abc');

    Storage::shouldReceive('disk')->once()->with('local')->andReturn($disk);

    expect(PrivateFileUrl::for('documents/ktp.pdf'))
        ->toBe('https://storage.example.test/private/documents/ktp.pdf?signature=abc');
});

it('menolak permintaan berkas privat tanpa tanda tangan', function () {
    Storage::fake('local');
    Storage::disk('local')->put('documents/ktp.pdf', 'isi dokumen');

    $this->get('/storage/documents/ktp.pdf')->assertForbidden();
});

it('menyajikan berkas privat melalui URL bertanda tangan', function () {
    Storage::fake('local');
    Storage::disk('local')->put('documents/ktp.pdf', 'isi dokumen');

    $this->get(PrivateFileUrl::for('documents/ktp.pdf'))
        ->assertOk()
        ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; sandbox");
});
