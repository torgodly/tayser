<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use App\Enums\Fulfilment\DeliveryBoardTab;
use App\Models\Branch;

/**
 * The delivery board's filters (MW-4.0): a KPI tab (null shows every order to hand over or
 * settle), a branch, and a search by order reference, customer or driver name.
 */
final readonly class DeliveryBoardFilter
{
    public function __construct(
        public ?DeliveryBoardTab $tab = null,
        public ?Branch $branch = null,
        public ?string $search = null,
        public int $perPage = 20,
    ) {}
}
