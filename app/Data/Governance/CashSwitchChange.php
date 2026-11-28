<?php

declare(strict_types=1);

namespace App\Data\Governance;

use App\Enums\Governance\ApprovalType;
use App\Enums\Governance\CashPurchaseMode;
use App\Support\Governance\ApprovalPayload;

/**
 * A proposal to set the global cash-purchase switch.
 */
final readonly class CashSwitchChange implements ApprovalPayload
{
    public function __construct(public CashPurchaseMode $mode) {}

    public function type(): ApprovalType
    {
        return ApprovalType::CashSwitchChange;
    }

    /**
     * @return array{mode: string}
     */
    public function toArray(): array
    {
        return ['mode' => $this->mode->value];
    }

    public static function fromArray(array $stored): static
    {
        return new self(CashPurchaseMode::from((string) $stored['mode']));
    }
}
