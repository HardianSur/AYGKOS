<?php

namespace App\Support;

/**
 * Normalisasi nomor WhatsApp Indonesia.
 */
final class WhatsappNumber
{
    /**
     * Ubah nomor Indonesia apa pun ke bentuk `62` tanpa tanda baca.
     */
    public static function normalize(?string $number): ?string
    {
        if ($number === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $number);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        return match (true) {
            str_starts_with($digits, '0') => '62'.substr($digits, 1),
            str_starts_with($digits, '8') => '62'.$digits,
            default => $digits,
        };
    }
}
