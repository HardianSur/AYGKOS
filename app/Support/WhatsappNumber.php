<?php

namespace App\Support;

/**
 * Normalisasi nomor WhatsApp Indonesia ke awalan `62`.
 */
final class WhatsappNumber
{
    /**
     * Buang karakter nonangka dan samakan awalan nomor menjadi `62`.
     */
    public static function normalize(?string $number): ?string
    {
        if ($number === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $number);

        if ($digits === null || $digits === '') {
            return null;
        }

        return match (true) {
            str_starts_with($digits, '0') => '62'.substr($digits, 1),
            str_starts_with($digits, '8') => '62'.$digits,
            default => $digits,
        };
    }
}
