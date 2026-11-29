<?php

declare(strict_types=1);

use App\Actions\Customers\SuspendCustomer;
use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\DecideDeductionDiscrepancy;
use App\Actions\Deductions\ImportDeductionResults;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Enums\Customers\CustomerSuspensionReason;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Deductions\DiscrepancyDecision;
use App\Enums\Deductions\DiscrepancyKind;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\BankIntegrationMode;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\TayserOrganization;
use App\Notifications\Deductions\CollectionNotification;
use App\States\Plans\InstallmentStatus\Deducted;
use App\Support\Deductions\DeductionFileColumns as C;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->bank = Collections::bank(BankIntegrationMode::Manual);
    $this->branch = Orders::branch();
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $this->plan = Collections::plan(Collections::customer($this->bank), $this->branch, Orders::headphones($this->branch));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    $this->batch = Collections::batch($this->bank);
    $this->officer = Collections::collector($this->bank);
    $installment = Collections::installment($this->plan, 1);
    $this->file = fn (string $amount): UploadedFile => UploadedFile::fake()->createWithContent('results.csv', implode(',', [C::INSTALLMENT, C::ACCOUNT, C::DEDUCTED_AMOUNT])."\n"
        .implode(',', [$installment->reference, (string) $this->plan->customer->account_number, $amount])."\n");
});

it('records a higher amount as the installment deducted once the officer decides (B-5.2 «مبلغ أعلى»)', function (): void {
    $tally = ImportDeductionResults::run($this->officer, $this->batch, ($this->file)('40.00'));
    $discrepancy = $this->batch->discrepancies()->sole();

    expect($tally['higher_amount'])->toBe(1)
        ->and($discrepancy->kind)->toBe(DiscrepancyKind::HigherAmount)
        ->and($discrepancy->expected_amount)->toBe(32_000)
        ->and($discrepancy->reported_amount)->toBe(40_000);

    DecideDeductionDiscrepancy::run($this->officer, $discrepancy, DiscrepancyDecision::RecordDeducted);
    ApproveDeductionBatch::run($this->officer, ReconcileDeductionBatch::run($this->officer, $this->batch));

    $installment = Collections::installment($this->plan, 1);
    expect($installment->status)->toBeInstanceOf(Deducted::class)
        ->and($installment->deduction_method)->toBe(DeductionMethod::File)
        ->and(fn () => DecideDeductionDiscrepancy::run($this->officer, $discrepancy, DiscrepancyDecision::Exclude))->toThrow(CollectionRefused::class);
});

it('refuses another bank, the activation officer and Tayser on the batch', function (): void {
    $file = ($this->file)('32.00');

    expect(fn () => ImportDeductionResults::run(Collections::collector(Collections::bank()), $this->batch, $file))->toThrow(AuthorizationException::class)
        ->and(fn () => ImportDeductionResults::run(staffMember(BankRole::ActivationOfficer, $this->bank), $this->batch, $file))->toThrow(AuthorizationException::class)
        ->and(fn () => ApproveDeductionBatch::run(staffMember(TayserRole::GeneralManager, TayserOrganization::current()), $this->batch))->toThrow(AuthorizationException::class);
});

it('keeps a customer from being suspended while their deduction is with the bank (B3-05)', function (): void {
    $manager = staffMember(BankRole::Manager, $this->bank);

    expect(fn () => SuspendCustomer::run($manager, $this->plan->customer, CustomerSuspensionReason::AccountHold))->toThrow(CustomerActionRefused::class);
});

it('reminds the bank of a waiting batch once a day (B-5.4)', function (): void {
    $officer = $this->officer;
    $this->travelTo(Collections::at('2026-10-26 09:20'));
    $this->artisan('deductions:remind-batches')->assertSuccessful();
    $this->artisan('deductions:remind-batches')->assertSuccessful();

    Notification::assertSentToTimes($officer, CollectionNotification::class, 1);
    Notification::assertSentTo($officer, CollectionNotification::class, fn (CollectionNotification $n): bool => $n->alert === CollectionAlert::BatchAwaitingResults);

    $this->travelTo(Collections::at('2026-10-27 09:20'));
    $this->artisan('deductions:remind-batches');
    Notification::assertSentToTimes($officer, CollectionNotification::class, 2);
});
