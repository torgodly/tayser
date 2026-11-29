<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Enums\Governance\ApprovalType;
use App\Support\Governance\ApprovalPayload;
use InvalidArgumentException;

/**
 * A proposed suspension of a store's installment selling for an unpaid share invoice (rules.md
 * R5.6, GS8-04): finance proposes it once the invoice is `dunning_suspend_days` past its month,
 * the general manager approves it. The invoice is the one that justifies it.
 */
final readonly class InstallmentSellingSuspension implements ApprovalPayload
{
    public function __construct(public string $invoicePublicId)
    {
        if (trim($invoicePublicId) === '') {
            throw new InvalidArgumentException('A suspension names the overdue invoice.');
        }
    }

    public function type(): ApprovalType
    {
        return ApprovalType::InstallmentSellingSuspension;
    }

    /**
     * @return array{invoice: string}
     */
    public function toArray(): array
    {
        return ['invoice' => $this->invoicePublicId];
    }

    public static function fromArray(array $stored): static
    {
        return new self((string) $stored['invoice']);
    }
}
