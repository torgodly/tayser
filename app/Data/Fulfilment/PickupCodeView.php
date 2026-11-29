<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use App\Models\Order;
use App\Models\PickupCode;
use Carbon\CarbonInterface;

/**
 * What the customer app shows on «رمز التسليم» (C-5.3): the 4-digit code for the order and,
 * while staff are locked out after 3 wrong attempts, until when.
 */
final readonly class PickupCodeView
{
    public function __construct(
        public string $order,
        public string $reference,
        public string $code,
        public ?CarbonInterface $lockedUntil,
    ) {}

    public static function of(Order $order, PickupCode $pickup): self
    {
        return new self($order->public_id, (string) $order->reference, $pickup->code, $pickup->isLocked(now()) ? $pickup->locked_until : null);
    }
}
