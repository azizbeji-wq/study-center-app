<?php

namespace App\Support;

class TunisianPhone
{
    /**
     * Normalise un numéro tunisien vers le format digits-only international : 216XXXXXXXX.
     * Retourne null si invalide.
     */
    public static function toDigits(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-().+]/', '', trim($raw));
        if (!$digits || !preg_match('/^\d+$/', $digits)) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '216') && strlen($digits) === 11) {
            return $digits;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 9) {
            return '216' . substr($digits, 1);
        }

        if (strlen($digits) === 8) {
            return '216' . $digits;
        }

        return null;
    }

    /**
     * Normalise un numéro tunisien vers le format E.164 : +216XXXXXXXX.
     */
    public static function toE164(?string $raw): ?string
    {
        $digits = self::toDigits($raw);
        return $digits ? '+' . $digits : null;
    }

    /**
     * Retourne toutes les variantes possibles d'un numéro pour rechercher dans `users.phone`.
     *
     * @return list<string>
     */
    public static function searchVariants(string $e164): array
    {
        $digits = ltrim($e164, '+');
        $local = str_starts_with($digits, '216') ? substr($digits, 3) : $digits;

        return array_values(array_unique(array_filter([
            $e164,
            $digits,
            $local,
            '00' . $digits,
        ])));
    }
}
