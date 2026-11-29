<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Enums\Governance\ApprovalType;
use App\Support\Governance\ApprovalPayload;
use InvalidArgumentException;

/**
 * A proposed rate p for one merchant (A-3.2 «تغيير النسبة»), in basis points. It applies to new
 * orders only: existing orders keep the rate in their snapshot.
 */
final readonly class MerchantRateChange implements ApprovalPayload
{
    public function __construct(public int $rateBps)
    {
        if ($rateBps < 1 || $rateBps > 10_000) {
            throw new InvalidArgumentException('The rate is between 0.01% and 100%.');
        }
    }

    public function type(): ApprovalType
    {
        return ApprovalType::MerchantRateChange;
    }

    /**
     * @return array{rate_bps: int}
     */
    public function toArray(): array
    {
        return ['rate_bps' => $this->rateBps];
    }

    public static function fromArray(array $stored): static
    {
        return new self((int) $stored['rate_bps']);
    }
}
