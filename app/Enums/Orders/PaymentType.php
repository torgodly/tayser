<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;
use App\Enums\Ledger\SaleType;

/**
 * How the customer pays an order: monthly installments from the salary, or cash at handover (GS3-04).
 */
enum PaymentType: string
{
    use LabelledInOrders;

    case Installment = 'installment';
    case Cash = 'cash';

    public function saleType(): SaleType
    {
        return $this === self::Installment ? SaleType::Installment : SaleType::Cash;
    }
}
