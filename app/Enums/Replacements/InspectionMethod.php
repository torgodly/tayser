<?php

declare(strict_types=1);

namespace App\Enums\Replacements;

use App\Enums\Concerns\LabelledInReplacements;

/**
 * How the defective product reaches the branch for inspection («كيف يصل المنتج للفحص؟», MW-5.2 4169:72756): the
 * customer brings it, or the store's driver collects it from the customer.
 */
enum InspectionMethod: string
{
    use LabelledInReplacements;

    case CustomerBrings = 'customer_brings';
    case StoreDriverCollects = 'store_driver_collects';
}
