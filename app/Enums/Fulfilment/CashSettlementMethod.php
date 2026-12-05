<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * How a cash difference recorded against a driver was settled (MW-4.4 «تسوية فرق الكاش», 4160:69136): «سلّم السائق
 * المبلغ نقداً», «خُصم من مستحقاته بالاتفاق», or «خطأ في العدّ · لا فرق» (the count was wrong; no money moves and a
 * note is required).
 */
enum CashSettlementMethod: string
{
    use LabelledInFulfilment;

    case HandedOver = 'handed_over';
    case DeductedByAgreement = 'deducted_by_agreement';
    case CountingError = 'counting_error';

    /**
     * A counting error clears the difference without money changing hands, so it must say why.
     */
    public function needsNote(): bool
    {
        return $this === self::CountingError;
    }
}
