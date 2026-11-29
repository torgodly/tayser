<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\CloseDeductionMonth;
use App\Actions\Deductions\MarkDeductionResults;
use App\Actions\Deductions\MarkInstallmentsPaidAtBranch;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Actions\Deductions\RunDeductionAttempt;
use App\Actions\Transfers\ConfirmMerchantTransfer;
use App\Actions\Transfers\ExecuteMerchantTransfer;
use App\Data\Deductions\BranchPayment;
use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionResult;
use App\Enums\Identity\BankRole;
use App\Models\Bank;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\Merchant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Collection;

/**
 * The demo's two deduction months at مصرف الجمهورية, driven by the bank's real actions as its
 * collection officer would (manual bank: the file is sent, results are marked and approved).
 * October: every installment deducted, the month closed and الريادة paid 46,800.00 on 1 November
 * (bank reference JMH-ST-20931). November: four failures on the 25th, one paid at the branch with
 * receipt RC-7781, two collected on the 28th and one moved to the end of its plan.
 */
final readonly class CollectionDemoCycle
{
    /** Positions (in the seeded order) of the customers whose November deduction fails on the 25th. */
    private const array NOVEMBER_FAILURES = [3 => 'insufficient', 7 => 'partial', 12 => 'salary', 20 => 'insufficient'];

    public function __construct(private Bank $bank, private Merchant $merchant) {}

    /**
     * @param  Closure(string): void  $at  moves the clock to a Tripoli moment
     */
    public function run(Closure $at): void
    {
        $officer = $this->bank->users()->holdingStaffRole([BankRole::CollectionOfficer])->firstOrFail();
        $october = CarbonImmutable::create(2026, 10, 1, 0, 0, 0, 'Africa/Tripoli');
        $november = $october->addMonthNoOverflow();

        $at('2026-10-25 06:10');
        $this->settle($officer, RunDeductionAttempt::run($this->bank, $october, DeductionBatch::FIRST_ATTEMPT), []);
        $at('2026-10-30 10:00');
        CloseDeductionMonth::run($officer, $this->bank, $october);
        $at('2026-11-01 09:30');
        $this->payTransfers($officer);

        $installments = Installment::query()->ofMerchant($this->merchant)->whereDate('due_month', $november->toDateString())->orderBy('id')->get()->values();
        $at('2026-11-25 06:10');
        $this->settle($officer, RunDeductionAttempt::run($this->bank, $november, DeductionBatch::FIRST_ATTEMPT), $this->novemberFailures($installments));
        $at('2026-11-26 11:00');
        MarkInstallmentsPaidAtBranch::run($officer, $this->bank, [new BranchPayment($installments[7], 'RC-7781')]);
        $at('2026-11-28 06:10');
        $this->settle($officer, RunDeductionAttempt::run($this->bank, $november, DeductionBatch::RETRY_ATTEMPT), [
            $installments[12]->reference => new ReportedDeduction($installments[12]->reference, DeductionResult::Failed, DeductionFailureReason::SalaryNotReceived, 0),
        ]);
    }

    /**
     * Marks every attempt of the batch (successes unless listed), reconciles and approves it.
     *
     * @param  array<string, ReportedDeduction>  $failures
     */
    private function settle(User $officer, ?DeductionBatch $batch, array $failures): void
    {
        if ($batch === null) {
            return;
        }

        $marks = $batch->attempts()->with('installment')->get()->map(fn (DeductionAttempt $attempt): ReportedDeduction => $failures[$attempt->installment->reference]
            ?? ReportedDeduction::success($attempt->installment->reference));

        MarkDeductionResults::run($officer, $batch, array_values($marks->all()));
        ApproveDeductionBatch::run($officer, ReconcileDeductionBatch::run($officer, $batch));
    }

    /**
     * @param  Collection<int, Installment>  $installments
     * @return array<string, ReportedDeduction>
     */
    private function novemberFailures(Collection $installments): array
    {
        $failures = [];

        foreach (self::NOVEMBER_FAILURES as $position => $kind) {
            $reference = $installments[$position]->reference;
            $failures[$reference] = match ($kind) {
                'partial' => new ReportedDeduction($reference, DeductionResult::PartialAsFailed, DeductionFailureReason::PartialDeduction, 600_000),
                'salary' => ReportedDeduction::failure($reference, DeductionFailureReason::SalaryNotReceived),
                default => ReportedDeduction::failure($reference, DeductionFailureReason::InsufficientBalance),
            };
        }

        return $failures;
    }

    private function payTransfers(User $officer): void
    {
        foreach ($this->bank->merchantTransfers()->get() as $transfer) {
            ConfirmMerchantTransfer::run($officer, ExecuteMerchantTransfer::run($officer, $transfer), 'JMH-ST-20931');
        }
    }
}
