<?php

declare(strict_types=1);

namespace NotreveZabbix;

class PhoneHelper
{
    public static function normalize(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        $phone = ltrim($phone, '+');
        return $phone;
    }

    public static function isGroup(string $destination): bool
    {
        return str_contains($destination, '@g.us');
    }

    /**
     * Returns the alternate number with/without the Brazilian ninth digit.
     * For DDDs with 9-digit local numbers: try removing the 9.
     * For DDDs with 8-digit local numbers: try adding the 9.
     */
    public static function brazilNinthDigitAlternate(string $phone): ?string
    {
        if (!str_starts_with($phone, '55')) {
            return null;
        }

        $local = substr($phone, 4);
        $ddd   = substr($phone, 2, 2);

        if (strlen($local) === 9 && $local[0] === '9') {
            return '55' . $ddd . substr($local, 1);
        }

        if (strlen($local) === 8) {
            return '55' . $ddd . '9' . $local;
        }

        return null;
    }

    public static function formatForDisplay(string $phone): string
    {
        if (strlen($phone) === 13 && str_starts_with($phone, '55')) {
            return '+' . substr($phone, 0, 2) . ' (' . substr($phone, 2, 2) . ') ' .
                substr($phone, 4, 5) . '-' . substr($phone, 9);
        }
        return '+' . $phone;
    }
}
