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
     * The national form with the middle digits hidden: `091 ••• 5678`.
     */
    public static function mask(PhoneNumber $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone->formatNational());

        return substr($digits, 0, 3).' ••• '.substr($digits, -4);
    }
}
