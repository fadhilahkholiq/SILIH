<?php

namespace App\Services;

class PhoneNormalizer
{
    /**
     * Normalize phone numbers into clean E.164 digits without '+' (defaulting local 08... to 62...).
     */
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }
}
