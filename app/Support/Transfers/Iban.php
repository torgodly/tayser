<?php

declare(strict_types=1);

namespace App\Support\Transfers;

/**
 * Libyan IBANs (LY + 2 check digits + 21 digits, ISO 13616): normalisation, the mod-97 check, the
 * masked form shown on screens (`••• 5678`) and the keyed hash used to compare accounts without
 * decrypting them.
 */
final class Iban
{
    public static function normalise(string $input): string
    {
        return strtoupper((string) preg_replace('/[\s-]+/', '', $input));
    }

    public static function isValid(string $iban): bool
    {
        if (preg_match('/^LY\d{23}$/', $iban) !== 1) {
            return false;
        }

        return self::mod97(substr($iban, 4).self::lettersToDigits(substr($iban, 0, 4))) === 1;
    }

    /**
     * Builds a valid IBAN from the 21-digit basic account number (demo data and tests).
     */
    public static function fromBasicAccount(string $digits): string
    {
        $check = 98 - self::mod97($digits.self::lettersToDigits('LY00'));

        return 'LY'.str_pad((string) $check, 2, '0', STR_PAD_LEFT).$digits;
    }

    public static function lastFour(string $iban): string
    {
        return substr($iban, -4);
    }

    public static function mask(string $lastFour): string
    {
        return '••• '.$lastFour;
    }

    public static function hash(string $iban): string
    {
        return hash_hmac('sha256', self::normalise($iban), (string) config('app.key'));
    }

    private static function lettersToDigits(string $value): string
    {
        return (string) preg_replace_callback('/[A-Z]/', fn (array $letter): string => (string) (ord($letter[0]) - 55), $value);
    }

    private static function mod97(string $digits): int
    {
        $remainder = 0;

        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder;
    }
}
