<?php

declare(strict_types=1);

namespace App\States\Transfers;

use App\Models\AccountChangeRequest;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * A new transfer account on its way to use (GS9, A-3.3, B-6.2): the owner's code, Tayser's
 * ownership check, the bank's beneficiary confirmation, then active; Tayser or the bank may reject
 * it with a reason, and the old account stays in use.
 *
 * @extends State<AccountChangeRequest>
 */
abstract class AccountChangeStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(PendingOtp::class)
            ->allowTransition(PendingOtp::class, TayserReview::class)
            ->allowTransition(TayserReview::class, BankConfirming::class)
            ->allowTransition(BankConfirming::class, Active::class)
            ->allowTransition([TayserReview::class, BankConfirming::class], Rejected::class);
    }

    public function label(): string
    {
        return __('transfers.enums.account_change_status.'.$this->getValue());
    }

    /**
     * Still on its way; at most one open request per merchant.
     */
    public function isOpen(): bool
    {
        return ! $this instanceof Active && ! $this instanceof Rejected;
    }

    /**
     * Confirmed by the owner and under review, so the merchant's transfers wait (GS9-01).
     */
    public function pausesTransfers(): bool
    {
        return $this instanceof TayserReview || $this instanceof BankConfirming;
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [PendingOtp::$name, TayserReview::$name, BankConfirming::$name];
    }
}
