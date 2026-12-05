<?php

declare(strict_types=1);

namespace App\States\Orders\Transitions;

use App\Settings\OperationsSettings;
use Spatie\ModelStates\DefaultTransition;

/**
 * partially_rejected → preparing, allowed only while the operations setting
 * `prepare_before_customer_confirms` is on (the owner's decision on MW-3.2 «بدء التجهيز» after a partial acceptance). Off, the merchant
 * waits for the customer to confirm the remainder.
 */
class PrepareBeforeCustomerConfirms extends DefaultTransition
{
    public static function enabled(): bool
    {
        return app(OperationsSettings::class)->prepare_before_customer_confirms;
    }

    public function canTransition(): bool
    {
        return self::enabled();
    }
}
