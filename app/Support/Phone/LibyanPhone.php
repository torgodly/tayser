<?php

declare(strict_types=1);

namespace App\Support\Phone;

use libphonenumber\NumberParseException;
use Propaganistas\LaravelPhone\PhoneNumber;
use Propaganistas\LaravelPhone\Rules\Phone;

/**
 * Libyan mobile numbers: the validation rule, normalization to E.164, and the masked display
 * form used on screens (`091 ••• 5678`).
 */
final class LibyanPhone
{
    public const string COUNTRY = 'LY';

    /**
     * The validation rule for a Libyan mobile number in any common notation.
     */
    public static function rule(): Phone
    {
        return (new Phone)->country(self::COUNTRY)->type('mobile');
    }

    /**
     * Parses `0912345678`, `091-234-5678` or `+218912345678`; null when it is not a Libyan mobile number.
     */
    public static function parse(string $input): ?PhoneNumber
    {
        try {
            $phone = new PhoneNumber($input, self::COUNTRY);

            if (! $phone->isValid() || ! $phone->isOfCountry(self::COUNTRY) || ! $phone->isOfType('mobile')) {
                return null;
            }

            return new PhoneNumber($phone->formatE164(), self::COUNTRY);
        } catch (NumberParseException) {
            return null;
        }
    }

    /**
     * A stable key for counters and rate limits: the E.164 form for any notation of the same
     * number, so `0912345678` and `+218912345678` share one counter; a hash of the trimmed input
     * for anything that is not a Libyan mobile number.
     */
    public static function key(string $input): string
    {
        return self::parse($input)?->formatE164() ?? 'invalid:'.hash('sha256', trim($input));
    }

    /**
     * The national form with the middle digits hidden: `091 ••• 5678`.
     */
    public static function mask(PhoneNumber $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone->formatNational());

        return substr($digits, 0, 3).' ••• '.substr($digits, -4);
    }

    /**
     * Where a code was sent, as the code screens draw it (merchant-web.md §0): `092 *** 4410`.
     */
    public static function maskCodeTarget(PhoneNumber $phone): string
    {
        return str_replace('•••', '***', self::mask($phone));
    }

    /**
     * The national form grouped as drawn on screens: `091 234 5678`.
     */
    public static function display(PhoneNumber $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone->formatNational());

        return substr($digits, 0, 3).' '.substr($digits, 3, 3).' '.substr($digits, 6);
    }
}
