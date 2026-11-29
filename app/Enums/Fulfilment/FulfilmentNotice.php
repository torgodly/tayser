<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * In-app notices to the branch team about deliveries and cash (MW-1.3).
 */
enum FulfilmentNotice: string
{
    use LabelledInFulfilment;

    case CustomerChoseAlternative = 'customer_chose_alternative';
    case ChoiceLapsed = 'choice_lapsed';
    case PickupWindowLapsed = 'pickup_window_lapsed';
    case CashDiscrepancy = 'cash_discrepancy';
    case DriverSmsFailed = 'driver_sms_failed';
}
