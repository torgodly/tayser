<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\Governance\ApprovalType;
use App\Support\Governance\ApprovalPayload;

/**
 * Test payload: a new rate for a subject merchant, carrying an amount the approver depends on.
 */
final readonly class FakeAmountChange implements ApprovalPayload
{
    public function __construct(public int $amount) {}

    public function type(): ApprovalType
    {
        return ApprovalType::CashSwitchChange;
    }

    /**
     * @return array{amount: int}
     */
    public function toArray(): array
    {
        return ['amount' => $this->amount];
    }

    public static function fromArray(array $stored): static
    {
        return new self((int) $stored['amount']);
    }
}
