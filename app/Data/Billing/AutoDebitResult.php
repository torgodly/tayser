<?php

declare(strict_types=1);

namespace App\Data\Billing;

/**
 * The bank's answer to a debit: taken (with the bank's reference) or declined (with its reason code).
 */
final readonly class AutoDebitResult
{
    private function __construct(public bool $succeeded, public ?string $reference, public ?string $declineReason) {}

    public static function taken(string $reference): self
    {
        return new self(true, $reference, null);
    }

    public static function declined(string $reason): self
    {
        return new self(false, null, $reason);
    }
}
