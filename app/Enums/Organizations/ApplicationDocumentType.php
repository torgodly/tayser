<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * The documents a store application carries (MW-0.4 step 5, A-3.1). The commercial register and the
 * owner's passport are required; the trade licence and the tax certificate are offered in step 5 as drawn; the others are asked for by name when missing (GS1-04).
 */
enum ApplicationDocumentType: string
{
    case CommercialRegister = 'commercial_register';
    case TradeLicense = 'trade_license';
    case OwnerPassport = 'owner_passport';
    case Lease = 'lease';
    case StorefrontPhoto = 'storefront_photo';
    case TaxCertificate = 'tax_certificate';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return __('organizations.enums.application_document_type.'.$this->value, [], $locale);
    }

    public function isRequired(): bool
    {
        return $this === self::CommercialRegister || $this === self::OwnerPassport;
    }

    public function collection(): string
    {
        return $this->value;
    }
}
