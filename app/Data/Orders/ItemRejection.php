<?php

declare(strict_types=1);

namespace App\Data\Orders;

use App\Enums\Orders\OrderRejectionReason;
use App\Models\OrderItem;

/**
 * One line the merchant rejects in a partial acceptance, with the reason (MW-3.2 «رفض جزئي»).
 */
final readonly class ItemRejection
{
    public function __construct(
        public OrderItem $item,
        public OrderRejectionReason $reason,
    ) {}
}
