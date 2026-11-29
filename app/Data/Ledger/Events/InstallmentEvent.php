<?php

declare(strict_types=1);

namespace App\Data\Ledger\Events;

use App\Data\Ledger\JournalEntryData;
use App\Models\Bank;
use App\Models\Merchant;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * A deduction attempt on one installment: deducted, or failed for the month. `attemptKey` tells apart
 * failures of the same installment in different months; `recoversArrears` marks a deduction that
 * settles an installment that had failed before; `paidAtBranch` marks cash the customer paid over a
 * bank branch's counter instead of a deduction from their account (B-5.3).
 */
final readonly class InstallmentEvent
{
    public function __construct(
        public Merchant $merchant,
        public Bank $bank,
        public Model $installment,
        public Lyd $amount,
        public CarbonImmutable $at,
        public ?Model $customer = null,
        public string $attemptKey = JournalEntryData::DEFAULT_KEY,
        public bool $recoversArrears = false,
        public bool $paidAtBranch = false,
    ) {}
}
