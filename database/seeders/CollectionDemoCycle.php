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
use App\States\Transfers\MerchantTransferStatus\Scheduled;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Collection;

/**
 * The demo's two deduction months at مصرف الجمهورية, driven by the bank's real actions as its
 * collection officer would (manual bank: the file is sent, results are marked and approved).
 * September and October: every installment deducted, the month closed and الريادة paid 46,800.00
 * on 1 October (JMH-ST-20417) and on 1 November (JMH-ST-20931). November: four failures on the 25th, one paid at the branch with
 * receipt RC-7781, one collected on the 28th and two moved to the end of their plans, one of a customer who moved his
 * salary to another bank on the 26th (MW-6.2 «نقل مرتبه»).
 */
final readonly class CollectionDemoCycle
{
    /**
     * Positions (in the seeded order) of the customers whose November deduction fails on the 25th, named as MW-6.0 draws
     * them: سالم و. is collected on the 28th, عمر و. pays at the branch, نوري ح. fails again and عادل ك., who moved his
     * salary to another bank, too; both move to the end of their plans.
     */
    private const array NOVEMBER_FAILURES = [0 => 'insufficient', 7 => 'partial', 16 => 'insufficient', 32 => 'salary'];

    /** The positions that fail the retry on the 28th, with the bank's reason. */
    private const array RETRY_FAILURES = [16 => 'insufficient', 32 => 'salary'];

    public function __construct(private Bank $bank, private Merchant $merchant) {}

    /**
     * @param  Closure(string): void  $at  moves the clock to a Tripoli moment
     * @param  (Closure(): void)|null  $beforeNovember  sales handed over after October's transfer, due from November
     */
    public function run(Closure $at, ?Closure $beforeNovember = null): void
    {
        $officer = $this->bank->users()->holdingStaffRole([BankRole::CollectionOfficer])->firstOrFail();
        $september = CarbonImmutable::create(2026, 9, 1, 0, 0, 0, 'Africa/Tripoli');
        $this->collectInFull($officer, $at, $september, 'JMH-ST-20417');
        $this->collectInFull($officer, $at, $september->addMonthNoOverflow(), 'JMH-ST-20931');
        $november = $september->addMonthsNoOverflow(2);

        if ($beforeNovember !== null) {
            $beforeNovember();
        }

        $installments = Installment::query()->ofMerchant($this->merchant)->whereDate('due_month', $november->toDateString())->orderBy('id')->get()->values();
        $at('2026-11-25 06:10');
        $this->settle($officer, RunDeductionAttempt::run($this->bank, $november, DeductionBatch::FIRST_ATTEMPT), $this->novemberFailures($installments));
        $at('2026-11-26 11:00');
        MarkInstallmentsPaidAtBranch::run($officer, $this->bank, [new BranchPayment($installments[7], 'RC-7781')]);
        $installments[32]->load('plan.customer')->plan->customer->forceFill(['salary_transferred_at' => now()])->save();
        $at('2026-11-28 06:10');
        $this->settle($officer, RunDeductionAttempt::run($this->bank, $november, DeductionBatch::RETRY_ATTEMPT), $this->retryFailures($installments));
    }

    /**
     * A month deducted in full on the 25th, closed on its last day and paid to the store on the
     * 1st of the next month with the bank's reference.
     *
     * @param  Closure(string): void  $at
     */
    private function collectInFull(User $officer, Closure $at, CarbonImmutable $month, string $bankReference): void
    {
        $at($month->setDay(25)->format('Y-m-d').' 06:10');
        $this->settle($officer, RunDeductionAttempt::run($this->bank, $month, DeductionBatch::FIRST_ATTEMPT), []);
        $at($month->endOfMonth()->format('Y-m-d').' 10:00');
        CloseDeductionMonth::run($officer, $this->bank, $month);
        $at($month->addMonthNoOverflow()->format('Y-m-d').' 09:30');

        foreach ($this->bank->merchantTransfers()->whereState('status', Scheduled::class)->get() as $transfer) {
            ConfirmMerchantTransfer::run($officer, ExecuteMerchantTransfer::run($officer, $transfer), $bankReference);
        }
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
    private function retryFailures(Collection $installments): array
    {
        $failures = [];

        foreach (self::RETRY_FAILURES as $position => $kind) {
            $reference = $installments[$position]->reference;
            $failures[$reference] = ReportedDeduction::failure($reference, $kind === 'salary' ? DeductionFailureReason::SalaryNotReceived : DeductionFailureReason::InsufficientBalance);
        }

        return $failures;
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
}
