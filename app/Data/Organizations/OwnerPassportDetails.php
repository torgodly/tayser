<?php

declare(strict_types=1);

namespace App\Data\Organizations;

/**
 * Step 3, as confirmed by the applicant: the owner's passport. It is personal data, so the
 * application keeps it encrypted; an expired passport cannot be used (MW-0.4 «الجواز منتهٍ»).
 */
final readonly class OwnerPassportDetails
{
    use ValidatesItself;

    public function __construct(
        public string $fullName,
        public string $passportNumber,
        public string $nationality,
        public string $birthDate,
        public string $expiresOn,
    ) {}

    public static function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:5', 'max:120'],
            'passport_number' => ['required', 'string', 'regex:/^[A-Z0-9]{6,12}$/'],
            'nationality' => ['required', 'string', 'size:3', 'alpha'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:-18 years'],
            'expires_on' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array{full_name: string, passport_number: string, nationality: string, birth_date: string, expires_on: string}
     */
    public function toArray(): array
    {
        return [
            'full_name' => trim($this->fullName),
            'passport_number' => strtoupper(trim($this->passportNumber)),
            'nationality' => strtoupper(trim($this->nationality)),
            'birth_date' => $this->birthDate,
            'expires_on' => $this->expiresOn,
        ];
    }
}
