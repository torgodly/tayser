<?php

declare(strict_types=1);

namespace App\Data\Organizations;

/**
 * What the document reader found on a commercial register photo; every value is a proposal the
 * applicant confirms or corrects (MW-0.4 step 1 «مُلئت تلقائياً من صورة السجل»).
 */
final readonly class CommercialRegisterReading
{
    public function __construct(
        public ?string $crNumber = null,
        public ?string $legalName = null,
        public ?string $expiresOn = null,
        public ?string $taxNumber = null,
        public ?string $ownerName = null,
    ) {}
}
