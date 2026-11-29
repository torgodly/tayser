<?php

declare(strict_types=1);

namespace App\Data\Organizations;

/**
 * Step 1, as the applicant confirmed it: the register number (one store per register), the legal
 * name the transfer account must match, the activity, the city and the register's expiry.
 */
final readonly class CommercialRegisterDetails
{
    use ValidatesItself;

    public function __construct(
        public string $crNumber,
        public string $legalName,
        public string $activity,
        public string $city,
        public string $expiresOn,
    ) {}

    public static function rules(): array
    {
        return [
            'cr_number' => ['required', 'string', 'regex:/^[A-Z0-9-]{4,32}$/'],
            'legal_name' => ['required', 'string', 'min:3', 'max:160'],
            'activity' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:60'],
            'expires_on' => ['required', 'date_format:Y-m-d', 'after:today'],
        ];
    }

    /**
     * @return array{cr_number: string, legal_name: string, activity: string, city: string, expires_on: string}
     */
    public function toArray(): array
    {
        return [
            'cr_number' => strtoupper(trim($this->crNumber)),
            'legal_name' => trim($this->legalName),
            'activity' => trim($this->activity),
            'city' => trim($this->city),
            'expires_on' => $this->expiresOn,
        ];
    }
}
