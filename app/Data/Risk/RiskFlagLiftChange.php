<?php

declare(strict_types=1);

namespace App\Data\Risk;

use App\Enums\Governance\ApprovalType;
use App\Support\Governance\ApprovalPayload;

/**
 * A proposed lift of a customer flag (A-2.1 «طلب رفع الإيقاف»), with the bank's receipt or
 * confirmation reference when the customer has paid (admin-web.md §5 «Flag lift needs bank payment
 * confirmation»). The approval's own reason explains the request.
 */
final readonly class RiskFlagLiftChange implements ApprovalPayload
{
    public function __construct(public ?string $receiptReference = null) {}

    public function type(): ApprovalType
    {
        return ApprovalType::RiskFlagLift;
    }

    /**
     * @return array{receipt_reference: string|null}
     */
    public function toArray(): array
    {
        return ['receipt_reference' => $this->receiptReference];
    }

    public static function fromArray(array $stored): static
    {
        return new self(isset($stored['receipt_reference']) ? (string) $stored['receipt_reference'] : null);
    }
}
