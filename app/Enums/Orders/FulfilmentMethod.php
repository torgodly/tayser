<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * How the customer receives the order: pickup at the branch or delivery by the store's driver.
 */
enum FulfilmentMethod: string
{
    use LabelledInOrders;

    case Pickup = 'pickup';
    case Delivery = 'delivery';
}
