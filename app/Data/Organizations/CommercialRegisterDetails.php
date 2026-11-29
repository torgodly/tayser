<?php

declare(strict_types=1);

namespace App\Data\Organizations;

/**
 * Step 1, as the applicant confirmed it (MW-0.4 4106:18277): the register number (one store per register), its
 * expiry, the tax number (optional for small stores), the owner's name as on their ID, and the legal name. The legal
 * name is not drawn in Figma but stays: the transfer account holder must match it (ADR 0006 §9) and the store keeps
 * it (`merchants.legal_name`). Activity and city are asked in step 2 only (D8).
 */
final readonly class CommercialRegisterDetails
{
    use ValidatesItself;

    public function __construct(
        public string $crNumber,
        public string $expiresOn,
        public ?string $taxNumber,
        public string $ownerName,
        public string $legalName,
    ) {}

    public static function rules(): array
    {
        return [
            'cr_number' => ['required', 'string', 'regex:/^[A-Z0-9-]{4,32}$/'],
            'expires_on' => ['required', 'date_format:Y-m-d', 'after:today'],
            'tax_number' => ['nullable', 'string', 'regex:/^(?:[0-9] ?){6,20}$/'],
            'owner_name' => ['required', 'string', 'min:5', 'max:120'],
            'legal_name' => ['required', 'string', 'min:3', 'max:160'],
        ];
    }

    /**
     * @return array{cr_number: string, expires_on: string, tax_number: string|null, owner_name: string, legal_name: string}
     */
    public function toArray(): array
    {
        $tax = $this->taxNumber === null ? '' : (string) preg_replace('/\s+/u', '', $this->taxNumber);

        return [
            'cr_number' => strtoupper(trim($this->crNumber)),
            'expires_on' => $this->expiresOn,
            'tax_number' => $tax === '' ? null : $tax,
            'owner_name' => trim($this->ownerName),
            'legal_name' => trim($this->legalName),
        ];
    }
}
