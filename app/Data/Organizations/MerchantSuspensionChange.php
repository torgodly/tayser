<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Enums\Governance\ApprovalType;
use App\Support\Governance\ApprovalPayload;
use InvalidArgumentException;

/**
 * A proposed suspension (with the reason the merchant will see, A-3.2) or reinstatement of a store.
 */
final readonly class MerchantSuspensionChange implements ApprovalPayload
{
    public const int MIN_REASON_LENGTH = 5;

    public function __construct(public bool $suspend, public ?string $merchantReason = null)
    {
        if ($suspend && mb_strlen(trim((string) $merchantReason)) < self::MIN_REASON_LENGTH) {
            throw new InvalidArgumentException('A suspension needs the reason shown to the merchant.');
        }
    }

    public static function suspension(string $merchantReason): self
    {
        return new self(true, trim($merchantReason));
    }

    public static function reinstatement(): self
    {
        return new self(false);
    }

    public function type(): ApprovalType
    {
        return ApprovalType::MerchantSuspension;
    }

    /**
     * @return array{suspend: bool, merchant_reason: string|null}
     */
    public function toArray(): array
    {
        return ['suspend' => $this->suspend, 'merchant_reason' => $this->suspend ? $this->merchantReason : null];
    }

    public static function fromArray(array $stored): static
    {
        return new self((bool) $stored['suspend'], isset($stored['merchant_reason']) ? (string) $stored['merchant_reason'] : null);
    }
}
