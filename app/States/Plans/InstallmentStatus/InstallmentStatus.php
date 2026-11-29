<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

use App\Models\Installment;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * One installment (docs/domain.md §5, R3.4): scheduled, then due in its month's batch, pending the
 * bank's confirmation in manual mode, and deducted or retried; a month that still fails moves to
 * the end of the plan; deducted installments are transferred to the merchant.
 *
 * @extends State<Installment>
 */
abstract class InstallmentStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Scheduled::class)
            ->allowTransition(Scheduled::class, Due::class)
            ->allowTransition([Due::class, Retrying::class], PendingBankConfirmation::class)
            ->allowTransition([Due::class, PendingBankConfirmation::class, Retrying::class, Failed::class], Deducted::class)
            ->allowTransition([Due::class, PendingBankConfirmation::class], Retrying::class)
            ->allowTransition([Due::class, PendingBankConfirmation::class, Retrying::class], Failed::class)
            ->allowTransition(Failed::class, MovedToEnd::class)
            ->allowTransition(Deducted::class, Transferred::class);
    }

    public function label(): string
    {
        return (string) __('collections.enums.installment_status.'.$this->getValue());
    }

    /**
     * Still to be collected: the plan keeps committing the customer's capacity for it.
     */
    public function isOpen(): bool
    {
        return in_array($this->getValue(), self::openValues(), true);
    }

    public function isCollected(): bool
    {
        return $this instanceof Deducted || $this instanceof Transferred;
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [Scheduled::$name, Due::$name, PendingBankConfirmation::$name, Retrying::$name, Failed::$name];
    }

    /**
     * Waiting for the bank in the current month (B-5.0 «قيد التنفيذ»).
     *
     * @return list<string>
     */
    public static function awaitingBankValues(): array
    {
        return [Due::$name, PendingBankConfirmation::$name, Retrying::$name];
    }

    /**
     * @return list<string>
     */
    public static function collectedValues(): array
    {
        return [Deducted::$name, Transferred::$name];
    }
}
