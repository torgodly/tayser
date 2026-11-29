<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Actions\Ledger\PostLedgerEvent;
use App\Actions\TayserShare\AccrueTayserShare;
use App\Data\Ledger\Events\InstallmentEvent;
use App\Data\Ledger\Events\MerchantTransferEvent;
use App\Data\Ledger\JournalEntryData;
use App\Data\TayserShare\ShareAccrualData;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Ledger\SaleType;
use App\Models\Installment;
use App\Models\MerchantTransfer;
use App\Support\Ledger\LedgerPostings;
use Carbon\CarbonImmutable;

/**
 * The collection's journal entries (ADR 0006 §2, Ledger): an installment deducted (clearing a
 * failed month's arrears when it replaces one), a month that failed (once per installment and
 * month), the monthly transfer, and Tayser's share accrued on each transferred installment at the
 * order's snapshot rate (R5.1, ADR 0002 §7). Posting is idempotent.
 */
final class CollectionLedger
{
    public static function deducted(Installment $installment, CarbonImmutable $at): void
    {
        PostLedgerEvent::run(LedgerPostings::installmentDeducted(self::event(
            $installment, $at, recovers: $installment->recoversArrears(), atBranch: $installment->deduction_method === DeductionMethod::Branch,
        )));
    }

    /**
     * A replacement installment is already in arrears (its original month posted the failure), so
     * its own failure posts nothing: posting it again would count the arrears twice.
     */
    public static function failed(Installment $installment, CarbonImmutable $at): void
    {
        if ($installment->recoversArrears()) {
            return;
        }

        PostLedgerEvent::run(LedgerPostings::deductionFailed(self::event($installment, $at, key: $installment->due_month->format('Y-m'))));
    }

    public static function transferred(MerchantTransfer $transfer, CarbonImmutable $at): void
    {
        PostLedgerEvent::run(LedgerPostings::transferToMerchant(new MerchantTransferEvent($transfer->bank, $transfer->merchant, $transfer, $transfer->amount(), $at)));

        $transfer->installments()->with('plan.merchant')->lazyById(200)->each(function (Installment $installment) use ($at): void {
            AccrueTayserShare::run(new ShareAccrualData(
                $installment->plan->merchant,
                $installment,
                SaleType::Installment,
                $installment->amount(),
                $installment->plan->rate_bps,
                $at,
            ));
        });
    }

    private static function event(Installment $installment, CarbonImmutable $at, string $key = JournalEntryData::DEFAULT_KEY, bool $recovers = false, bool $atBranch = false): InstallmentEvent
    {
        $plan = $installment->plan;

        return new InstallmentEvent($plan->merchant, $plan->bank, $installment, $installment->amount(), $at, $plan->customer, $key, $recovers, $atBranch);
    }
}
