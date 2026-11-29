<?php

declare(strict_types=1);

use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\CloseDeductionMonth;
use App\Actions\Deductions\MarkDeductionResults;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\BankIntegrationMode;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\AuditEntry;
use App\Models\DeductionBatch;
use App\States\Plans\InstallmentStatus\Deducted;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Orders;

/**
 * H3 (wave 3 review): every open month is processed in its own right. A month whose deduction
 * days were missed is sent late in its own batches, never added to the next month's; a late
 * approval still gets its month's retry; an installment that missed its month's batch moves a
 * month later, and the month cannot close while one is still unsent.
 */
beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->branch = Orders::branch();
    $this->headphones = Orders::headphones($this->branch);
    $this->october = CarbonImmutable::create(2026, 10, 1);
    $this->batchOf = fn ($bank, string $month, int $attempt): ?DeductionBatch => $bank->deductionBatches()
        ->whereDate('month', "{$month}-01")->where('attempt_no', $attempt)->first();
});

it('catches up a month the server missed in its own batches, so November is charged once (outage 25–31 Oct)', function (): void {
    $bank = Collections::bank();
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $plan = Collections::plan(Collections::customer($bank), $this->branch, $this->headphones);
    $amount = Collections::installment($plan, 1)->amount;
    Collections::api()->failNext(Collections::installment($plan, 1)->reference);

    $this->travelTo(Collections::at('2026-11-01 06:10')); // nothing ran from the 25th to the 31st
    $this->artisan('deductions:run-days');

    $octoberFirst = ($this->batchOf)($bank, '2026-10', DeductionBatch::FIRST_ATTEMPT);
    $octoberRetry = ($this->batchOf)($bank, '2026-10', DeductionBatch::RETRY_ATTEMPT);
    expect([$octoberFirst?->expected_count, $octoberFirst?->expected_amount])->toBe([1, $amount])
        ->and($octoberRetry?->expected_count)->toBe(1)
        ->and(Collections::installment($plan, 1)->status)->toBeInstanceOf(Deducted::class)
        ->and(($this->batchOf)($bank, '2026-11', DeductionBatch::FIRST_ATTEMPT))->toBeNull();

    $this->travelTo(Collections::at('2026-11-25 06:10'));
    $this->artisan('deductions:run-days');
    $this->artisan('deductions:run-days');

    $november = ($this->batchOf)($bank, '2026-11', DeductionBatch::FIRST_ATTEMPT);
    expect([$november?->expected_count, $november?->expected_amount])->toBe([1, $amount])
        ->and($november?->attempts()->sole()->installment_id)->toBe(Collections::installment($plan, 2)->id)
        ->and($bank->deductionBatches()->count())->toBe(3);
});

it('still sends the month\'s retry when a manual bank approves the first attempt after the month\'s last run', function (): void {
    $bank = Collections::bank(BankIntegrationMode::Manual);
    $officer = Collections::collector($bank);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $installment = Collections::installment(Collections::plan(Collections::customer($bank), $this->branch, $this->headphones), 1);
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');

    $this->travelTo(Collections::at('2026-10-31 12:00'));
    $first = Collections::batch($bank);
    MarkDeductionResults::run($officer, $first, [ReportedDeduction::failure($installment->reference, DeductionFailureReason::SalaryNotReceived)]);
    ApproveDeductionBatch::run($officer, ReconcileDeductionBatch::run($officer, $first));

    $this->travelTo(Collections::at('2026-11-01 06:10'));
    $this->artisan('deductions:run-days');

    $retry = ($this->batchOf)($bank, '2026-10', DeductionBatch::RETRY_ATTEMPT);
    expect($retry?->reference)->toStartWith('DED-2026-10-B')
        ->and($retry?->attempts()->sole()->installment_id)->toBe($installment->id)
        ->and(fn () => CloseDeductionMonth::run($officer, $bank, $this->october))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::MonthHasOpenBatches));
});

it('refuses closing a month with an unsent installment, then moves it a month later without a failure', function (): void {
    $bank = Collections::bank();
    $officer = Collections::collector($bank);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    Collections::plan(Collections::customer($bank), $this->branch, $this->headphones);
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    $this->travelTo(Collections::at('2026-10-24 20:00')); // delivered before the 25th, its plan created after the batch went out
    $late = Collections::plan(Collections::customer($bank), $this->branch, $this->headphones);

    $this->travelTo(Collections::at('2026-10-29 10:00'));
    expect(fn () => CloseDeductionMonth::run($officer, $bank, $this->october))
        ->toThrow(fn (CollectionRefused $refused) => expect([$refused->reason, $refused->details])->toBe([CollectionRefusalReason::MonthHasUnsentInstallments, ['count' => 1]]));

    $this->artisan('deductions:run-days');

    expect(Collections::installment($late, 1)->due_month->format('Y-m'))->toBe('2026-11')
        ->and(Collections::installment($late, 12)->due_month->format('Y-m'))->toBe('2027-10')
        ->and($late->refresh()->ends_on->toDateString())->toBe('2027-10-25')
        ->and(AuditEntry::query()->where('event', AuditEvent::InstallmentPostponed->value)->count())->toBe(1)
        ->and(sms()->lastMessageTo($late->customer->phone->formatE164()))->toContain('2026-11-25')
        ->and(CloseDeductionMonth::run($officer, $bank, $this->october)->failed_count)->toBe(0);

    $this->travelTo(Collections::at('2026-11-25 06:10'));
    $this->artisan('deductions:run-days');

    expect(($this->batchOf)($bank, '2026-11', DeductionBatch::FIRST_ATTEMPT)?->attempts()
        ->whereHas('installment', fn ($installment) => $installment->where('installment_plan_id', $late->id))->count())->toBe(1);
});
