<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * How a cash difference recorded against a driver was settled (MW-4.4 «تسوية فرق الكاش»).
 */
enum CashSettlementMethod: string
{
    use LabelledInFulfilment;

    case HandedOver = 'handed_over';
    case DeductedByAgreement = 'deducted_by_agreement';
}
