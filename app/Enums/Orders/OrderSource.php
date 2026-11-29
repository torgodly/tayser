<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * Where an order came from: the customer app, an in-store sale session (MW-1.2) or a bundle.
 */
enum OrderSource: string
{
    use LabelledInOrders;

    case App = 'app';
    case InStore = 'in_store';
    case Bundle = 'bundle';
}
