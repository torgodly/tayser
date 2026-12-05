<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use App\Enums\Fulfilment\DeliveryBoardTab;
use App\Enums\Orders\FulfilmentMethod;
use App\Models\Branch;
use Carbon\CarbonImmutable;

/**
 * The delivery board's filters (MW-4.0): a KPI tab (null shows every order to hand over or
 * settle), a branch, a search by order reference, customer or driver name, and for the rows
 * pickup or delivery («الاستلام») and the days the order became ready («الفترة», Tripoli days).
 */
final readonly class DeliveryBoardFilter
{
    public function __construct(
        public ?DeliveryBoardTab $tab = null,
        public ?Branch $branch = null,
        public ?string $search = null,
        public int $perPage = 20,
        public ?FulfilmentMethod $fulfilment = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
    ) {}
}
