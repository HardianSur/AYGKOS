<?php

namespace App\Support;

use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Membentuk tautan sementara untuk berkas pada disk privat (`local`).
 *
 * Driver lokal memakai route `storage.local` bertanda tangan relatif.
 * Driver object storage yang menyediakan temporary URL memakai tautan
 * bertanda tangan langsung dari driver tersebut.
 */
final class PrivateFileUrl
{
    /** Masa berlaku tautan dalam menit. */
    public const EXPIRY_MINUTES = 10;

    /**
     * Bentuk URL bertanda tangan untuk path berkas privat.
     */
    public static function for(string $path): string
    {
        $disk = Storage::disk('local');

        if (! $disk instanceof LocalFilesystemAdapter && $disk->providesTemporaryUrls()) {
            return $disk->temporaryUrl(
                $path,
                now()->addMinutes(self::EXPIRY_MINUTES),
            );
        }

        // Route `storage.local` memakai hasValidRelativeSignature(), sehingga
        // tanda tangan harus dibentuk dari URL relatif, bukan URL absolut.
        return URL::temporarySignedRoute(
            'storage.local',
            now()->addMinutes(self::EXPIRY_MINUTES),
            ['path' => ltrim($path, '/')],
            absolute: false,
        );
    }
}
