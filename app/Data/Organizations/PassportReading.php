<?php

declare(strict_types=1);

namespace App\Data\Organizations;

/**
 * What the document reader found on the passport page and its machine-readable zone; proposals the
 * applicant confirms (MW-0.4 step 3).
 */
final readonly class PassportReading
{
    public function __construct(
        public ?string $fullName = null,
        public ?string $passportNumber = null,
        public ?string $nationality = null,
        public ?string $birthDate = null,
        public ?string $expiresOn = null,
    ) {}
}
