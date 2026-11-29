<?php

declare(strict_types=1);

use App\Actions\Deductions\CloseDeductionMonth;
use App\Actions\Deductions\MarkInstallmentsPaidAtBranch;
use App\Actions\Deductions\MoveInstallmentToEnd;
use App\Data\Deductions\BranchPayment;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\BankIntegrationMode;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\MerchantTransfer;
use App\Models\TayserOrganization;
use App\Notifications\Deductions\CollectionNotification;
use App\States\Deductions\Closed;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $headphones = Orders::headphones($this->branch);
    $this->paid = Collections::plan(Collections::customer($this->bank), $this->branch, $headphones);
    $this->failing = Collections::plan(Collections::customer($this->bank), $this->branch, $headphones);
    $this->moving = Collections::plan(Collections::customer($this->bank), $this->branch, $headphones);
    $this->officer = Collections::collector($this->bank);
    $this->october = CarbonImmutable::create(2026, 10, 1);

    foreach ([$this->failing, $this->moving] as $plan) {
        Collections::api()->failNext(Collections::installment($plan, 1)->reference);
    }

    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
});

it('marks failed installments paid at the branch with a receipt each, in bulk (B-5.3, B5-06)', function (): void {
    $installment = Collections::installment($this->failing, 1);

    expect(fn () => MarkInstallmentsPaidAtBranch::run($this->officer, $this->bank, [new BranchPayment($installment, ' ')]))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::ReceiptRequired))
        ->and(fn () => MarkInstallmentsPaidAtBranch::run($this->officer, $this->bank, [new BranchPayment(Collections::installment($this->paid, 1), 'RC-1')]))
        ->toThrow(CollectionRefused::class);

    MarkInstallmentsPaidAtBranch::run($this->officer, $this->bank, [new BranchPayment($installment, 'RC-7781')]);

    expect($installment->refresh()->status)->toBeInstanceOf(Deducted::class)
        ->and($installment->deduction_method)->toBe(DeductionMethod::Branch)
        ->and($installment->receipt_reference)->toBe('RC-7781');
});

it('moves an installment to the end now instead of waiting for the retry (B-5.3)', function (): void {
    $replacement = MoveInstallmentToEnd::run($this->officer, $this->bank, Collections::installment($this->moving, 1));

    expect(Collections::installment($this->moving, 1)->status)->toBeInstanceOf(MovedToEnd::class)
        ->and($replacement->sequence)->toBe(13)
        ->and(fn () => MoveInstallmentToEnd::run($this->officer, $this->bank, Collections::installment($this->paid, 1)))->toThrow(CollectionRefused::class)
        ->and(fn () => MoveInstallmentToEnd::run($this->officer, Collections::bank(), Collections::installment($this->failing, 1)))
        ->toThrow(AuthorizationException::class);
});

it('refuses closing a month with installments still waiting, then closes it (B-5.4, GS7-06)', function (): void {
    $finance = staffMember(TayserRole::Finance, TayserOrganization::current());
    Collections::payableAccount($this->branch, $this->bank);

    expect(fn () => CloseDeductionMonth::run($this->officer, $this->bank, $this->october))
        ->toThrow(fn (CollectionRefused $refused) => expect([$refused->reason, $refused->details])->toBe([CollectionRefusalReason::MonthHasPendingInstallments, ['count' => 2]]))
        ->and(fn () => CloseDeductionMonth::run($this->officer, $this->bank, CarbonImmutable::create(2026, 12, 1)))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::MonthNotStarted));

    MoveInstallmentToEnd::run($this->officer, $this->bank, Collections::installment($this->moving, 1));
    $this->travelTo(Collections::at('2026-10-28 06:10'));
    $this->artisan('deductions:run-days');

    $close = CloseDeductionMonth::run($this->officer, $this->bank, $this->october);

    expect($close->succeeded_count)->toBe(2)
        ->and($close->succeeded_amount)->toBe(64_000)
        ->and($close->failed_count)->toBe(1)
        ->and($this->bank->deductionBatches()->get()->every(fn ($batch): bool => $batch->status instanceof Closed))->toBeTrue()
        ->and(MerchantTransfer::query()->sole()->amount)->toBe(64_000)
        ->and(fn () => CloseDeductionMonth::run($this->officer, $this->bank, $this->october))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::MonthAlreadyClosed));
    Notification::assertSentTo($finance, CollectionNotification::class, fn (CollectionNotification $n): bool => $n->alert === CollectionAlert::MonthClosed);
});

it('refuses closing while a batch is not approved', function (): void {
    $manual = Collections::bank(BankIntegrationMode::Manual);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    Collections::plan(Collections::customer($manual), $this->branch, Orders::phone($this->branch));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');

    expect(fn () => CloseDeductionMonth::run(Collections::collector($manual), $manual, $this->october))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::MonthHasOpenBatches));
});
