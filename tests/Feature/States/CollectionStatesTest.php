<?php

declare(strict_types=1);

use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Deductions\DeductionResult;
use App\Enums\Deductions\DiscrepancyDecision;
use App\Enums\Deductions\DiscrepancyKind;
use App\Enums\Risk\RiskFlagStatus;
use App\Enums\Risk\RiskFlagType;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\MerchantTransfer;
use App\States\Deductions\Approved;
use App\States\Deductions\Closed;
use App\States\Deductions\DeductionBatchStatus;
use App\States\Deductions\Draft;
use App\States\Deductions\Exported;
use App\States\Deductions\Reconciled;
use App\States\Deductions\ResultsImported;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentPlanStatus\Cancelled;
use App\States\Plans\InstallmentPlanStatus\Completed;
use App\States\Plans\InstallmentPlanStatus\InstallmentPlanStatus;
use App\States\Plans\InstallmentStatus as I;
use App\States\Transfers\MerchantTransferStatus as T;
use Illuminate\Database\Eloquent\Model;
use Spatie\ModelStates\Exceptions\TransitionNotFound;

/**
 * @param  list<class-string>  $all
 * @param  list<class-string>  $allowed
 */
function expectTransitions(Model $model, array $all, array $allowed): void
{
    foreach ($all as $to) {
        expect($model->getAttribute('status')->canTransitionTo($to))->toBe(in_array($to, $allowed, true), $model->getAttribute('status')->getValue()." → {$to}");
    }
}

it('allows exactly the documented plan transitions', function (string $from, array $allowed): void {
    expectTransitions(InstallmentPlan::factory()->create(['status' => $from]), [Active::class, Completed::class, Cancelled::class], $allowed);
})->with([
    'active' => [Active::class, [Completed::class, Cancelled::class]],
    'completed' => [Completed::class, []],
    'cancelled' => [Cancelled::class, []],
]);

it('allows exactly the documented installment transitions', function (string $from, array $allowed): void {
    $all = [I\Scheduled::class, I\Due::class, I\PendingBankConfirmation::class, I\Deducted::class, I\Retrying::class, I\Failed::class, I\MovedToEnd::class, I\Transferred::class];

    expectTransitions(Installment::factory()->create(['status' => $from]), $all, $allowed);
})->with([
    'scheduled' => [I\Scheduled::class, [I\Due::class]],
    'due' => [I\Due::class, [I\PendingBankConfirmation::class, I\Deducted::class, I\Retrying::class, I\Failed::class]],
    'pending' => [I\PendingBankConfirmation::class, [I\Deducted::class, I\Retrying::class, I\Failed::class]],
    'retrying' => [I\Retrying::class, [I\PendingBankConfirmation::class, I\Deducted::class, I\Failed::class]],
    'failed' => [I\Failed::class, [I\Deducted::class, I\MovedToEnd::class]],
    'deducted' => [I\Deducted::class, [I\Transferred::class]],
    'moved' => [I\MovedToEnd::class, []],
    'transferred' => [I\Transferred::class, []],
]);

it('allows exactly the documented batch transitions', function (string $from, array $allowed): void {
    $all = [Draft::class, Exported::class, ResultsImported::class, Reconciled::class, Approved::class, Closed::class];

    expectTransitions(DeductionBatch::factory()->create(['status' => $from]), $all, $allowed);
})->with([
    'draft' => [Draft::class, [Exported::class]],
    'exported' => [Exported::class, [ResultsImported::class]],
    'results imported' => [ResultsImported::class, [Reconciled::class]],
    'reconciled' => [Reconciled::class, [ResultsImported::class, Approved::class]],
    'approved' => [Approved::class, [Closed::class]],
    'closed' => [Closed::class, []],
]);

it('allows exactly the documented transfer transitions', function (string $from, array $allowed): void {
    $all = [T\Scheduled::class, T\Paused::class, T\Late::class, T\Failed::class, T\Sent::class, T\Received::class];

    expectTransitions(MerchantTransfer::factory()->create(['status' => $from]), $all, $allowed);
})->with([
    'scheduled' => [T\Scheduled::class, [T\Paused::class, T\Late::class, T\Failed::class, T\Sent::class]],
    'paused' => [T\Paused::class, [T\Scheduled::class, T\Late::class]],
    'late' => [T\Late::class, [T\Paused::class, T\Failed::class, T\Sent::class]],
    'failed' => [T\Failed::class, [T\Paused::class, T\Scheduled::class, T\Sent::class]],
    'sent' => [T\Sent::class, [T\Received::class]],
    'received' => [T\Received::class, []],
]);

it('throws on an illegal transition and labels every status in Arabic and English', function (): void {
    $installment = Installment::factory()->create();

    expect(fn () => $installment->status->transitionTo(I\Transferred::class))->toThrow(TransitionNotFound::class);

    foreach (['ar', 'en'] as $locale) {
        app()->setLocale($locale);

        foreach ([I\InstallmentStatus::class, T\MerchantTransferStatus::class, DeductionBatchStatus::class, InstallmentPlanStatus::class] as $base) {
            foreach ($base::all() as $state) {
                $label = (new $state(new Installment))->label();
                expect($label)->not->toStartWith('collections.');
            }
        }
    }
});

it('labels every collection enum in Arabic and English', function (string $enum): void {
    foreach (['ar', 'en'] as $locale) {
        foreach ($enum::cases() as $case) {
            expect($case->label($locale))->not->toStartWith('collections.');
        }
    }
})->with([
    DeductionResult::class,
    DeductionFailureReason::class,
    DeductionMethod::class,
    DiscrepancyKind::class,
    DiscrepancyDecision::class,
    RiskFlagType::class,
    RiskFlagStatus::class,
]);
