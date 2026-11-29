<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

use App\Models\LimitIncreaseRequest;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * A limit-increase request (docs/domain.md §5, MW-8.2, B-4): the customer consents first, then the
 * bank decides; above the officer's authority a manager decides through a second approval.
 *
 * @extends State<LimitIncreaseRequest>
 */
abstract class LimitIncreaseStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(AwaitingCustomer::class)
            ->allowTransition(AwaitingCustomer::class, CustomerRejected::class)
            ->allowTransition(AwaitingCustomer::class, AtBank::class)
            ->allowTransition([AwaitingCustomer::class, AtBank::class, AwaitingBankManager::class], Withdrawn::class)
            ->allowTransition(AtBank::class, AwaitingBankManager::class)
            ->allowTransition(AwaitingBankManager::class, AtBank::class)
            ->allowTransition([AtBank::class, AwaitingBankManager::class], Approved::class)
            ->allowTransition([AtBank::class, AwaitingBankManager::class], PartiallyApproved::class)
            ->allowTransition([AtBank::class, AwaitingBankManager::class], Rejected::class)
            ->allowTransition([AwaitingCustomer::class, AtBank::class, AwaitingBankManager::class], Expired::class);
    }

    public function label(): string
    {
        return __('limit_increase.enums.limit_increase_status.'.$this->getValue());
    }

    /**
     * Still waiting for an answer; one open request per merchant and customer (MW-8.3).
     */
    public function isOpen(): bool
    {
        return in_array($this->getValue(), self::openValues(), true);
    }

    /**
     * The bank holds the request: its 48-hour clock runs.
     */
    public function isAtBank(): bool
    {
        return $this instanceof AtBank || $this instanceof AwaitingBankManager;
    }

    public function isApproved(): bool
    {
        return $this instanceof Approved || $this instanceof PartiallyApproved;
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [AwaitingCustomer::$name, AtBank::$name, AwaitingBankManager::$name];
    }

    /**
     * What the bank's queue shows: everything after the customer's consent (B-4.0).
     *
     * @return list<string>
     */
    public static function bankVisibleValues(): array
    {
        return [AtBank::$name, AwaitingBankManager::$name, Approved::$name, PartiallyApproved::$name, Rejected::$name, Expired::$name];
    }
}
