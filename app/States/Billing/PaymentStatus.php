<?php

declare(strict_types=1);

namespace App\States\Billing;

use App\Models\MerchantPayment;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * A merchant payment's verification (domain.md §6, MW-7.2): a payment the owner reported waits for
 * finance to find the money (within one business day); finance verifies it or reports it not
 * found, and the owner can then add a receipt for another look. A payment finance records itself
 * is verified from the start.
 *
 * @extends State<MerchantPayment>
 */
abstract class PaymentStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(PendingVerification::class)
            ->allowTransition(PendingVerification::class, Verified::class)
            ->allowTransition(PendingVerification::class, NotFound::class)
            ->allowTransition(NotFound::class, PendingVerification::class)
            ->allowTransition(NotFound::class, Verified::class);
    }

    public function label(?string $locale = null): string
    {
        return __('billing.enums.payment_status.'.$this->getValue(), [], $locale);
    }

    public function awaitsFinance(): bool
    {
        return $this instanceof PendingVerification;
    }
}
