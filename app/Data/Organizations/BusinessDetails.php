<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Support\Phone\LibyanPhone;
use libphonenumber\NumberParseException;
use Propaganistas\LaravelPhone\PhoneNumber;
use Propaganistas\LaravelPhone\Rules\Phone;

/**
 * Step 2 (MW-0.4 4106:18436), reviewed by the applicant: the name customers see in Arabic and in English, the
 * business type, the city and the store's phone (any Libyan number, landline included, kept in E.164), plus an
 * optional description no screen asks for yet. The builder's optional e-mail is gone: nothing used it (D8).
 */
final readonly class BusinessDetails
{
    use ValidatesItself;

    public function __construct(
        public string $tradeName,
        public string $tradeNameEn,
        public string $category,
        public string $city,
        public string $storePhone,
        public ?string $description = null,
    ) {}

    public static function rules(): array
    {
        return [
            'trade_name' => ['required', 'string', 'min:2', 'max:120'],
            'trade_name_en' => ['required', 'string', 'min:2', 'max:120', 'regex:/^[A-Za-z0-9 &\'.,-]+$/'],
            'category' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:60'],
            'store_phone' => ['required', 'string', 'max:20', (new Phone)->country(LibyanPhone::COUNTRY)],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array{trade_name: string, trade_name_en: string, category: string, city: string, store_phone: string, description: string|null}
     */
    public function toArray(): array
    {
        return [
            'trade_name' => trim($this->tradeName),
            'trade_name_en' => (string) preg_replace('/\s+/', ' ', trim($this->tradeNameEn)),
            'category' => trim($this->category),
            'city' => trim($this->city),
            'store_phone' => self::e164($this->storePhone),
            'description' => $this->description === null || trim($this->description) === '' ? null : trim($this->description),
        ];
    }

    /**
     * The E.164 form of a valid Libyan number (`021 334 8812` → `+218213348812`); anything else is kept as typed so
     * the rule refuses it.
     */
    private static function e164(string $phone): string
    {
        try {
            $number = new PhoneNumber(trim($phone), LibyanPhone::COUNTRY);

            return $number->isValid() && $number->isOfCountry(LibyanPhone::COUNTRY) ? $number->formatE164() : trim($phone);
        } catch (NumberParseException) {
            return trim($phone);
        }
    }
}
