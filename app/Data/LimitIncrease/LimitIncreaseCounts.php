<?php

declare(strict_types=1);

namespace App\Data\LimitIncrease;

use App\States\LimitIncrease\Approved;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\CustomerRejected;
use App\States\LimitIncrease\Expired;
use App\States\LimitIncrease\PartiallyApproved;
use App\States\LimitIncrease\Rejected;
use App\States\LimitIncrease\Withdrawn;

/**
 * The KPI cards of a limit-increase list (MW-8.0, B-4.0): open requests counted now, closed ones
 * within the caller's window (the store's last 60 days, the bank's current month).
 */
final readonly class LimitIncreaseCounts
{
    /**
     * @param  array<string, int>  $openByStatus
     * @param  array<string, int>  $closedByStatus
     */
    public function __construct(private array $openByStatus, private array $closedByStatus) {}

    public function awaitingCustomer(): int
    {
        return $this->openByStatus[AwaitingCustomer::$name] ?? 0;
    }

    /**
     * Everything the bank holds, the requests waiting for its manager included.
     */
    public function atBank(): int
    {
        return ($this->openByStatus[AtBank::$name] ?? 0) + $this->awaitingBankManager();
    }

    public function awaitingBankManager(): int
    {
        return $this->openByStatus[AwaitingBankManager::$name] ?? 0;
    }

    public function open(): int
    {
        return array_sum($this->openByStatus);
    }

    /**
     * Approved in full or in part.
     */
    public function approved(): int
    {
        return ($this->closedByStatus[Approved::$name] ?? 0) + ($this->closedByStatus[PartiallyApproved::$name] ?? 0);
    }

    public function rejected(): int
    {
        return $this->closedByStatus[Rejected::$name] ?? 0;
    }

    public function closed(): int
    {
        return array_sum($this->closedByStatus);
    }

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'open' => $this->open(),
            'awaiting_customer' => $this->awaitingCustomer(),
            'at_bank' => $this->atBank(),
            'awaiting_bank_manager' => $this->awaitingBankManager(),
            'approved' => $this->approved(),
            'partially_approved' => $this->closedByStatus[PartiallyApproved::$name] ?? 0,
            'rejected' => $this->rejected(),
            'expired' => $this->closedByStatus[Expired::$name] ?? 0,
            'customer_rejected' => $this->closedByStatus[CustomerRejected::$name] ?? 0,
            'withdrawn' => $this->closedByStatus[Withdrawn::$name] ?? 0,
            'closed' => $this->closed(),
        ];
    }
}
