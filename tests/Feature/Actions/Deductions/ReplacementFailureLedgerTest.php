<?php

declare(strict_types=1);

use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Plans\PlanDuration;
use App\Models\Installment;
use App\Models\JournalEntry;
use App\States\Plans\InstallmentPlanStatus\Completed;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;
use Tests\Support\Journeys;
use Tests\Support\Orders;

/**
 * H2 (wave 3 review): a replacement installment is already in arrears, so when it fails again its
 * failure posts nothing; its later deduction clears the one arrears posting.
 */
it('posts a failed month once even when its replacement fails again, and clears it on collection', function (): void {
    Notification::fake();
    $bank = Collections::bank();
    $branch = Orders::branch();
    $customer = Collections::customer($bank);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $plan = Collections::planOver(PlanDuration::ThreeMonths, $customer, $branch, Orders::headphones($branch));

    $failing = ['2026-10' => 1, '2027-01' => 4];

    foreach (['2026-10', '2026-11', '2026-12', '2027-01', '2027-02'] as $month) {
        foreach (['25', '28'] as $day) {
            if (isset($failing[$month])) {
                Collections::api()->failNext(Collections::installment($plan, $failing[$month])->reference);
            }

            $this->travelTo(Collections::at("{$month}-{$day} 06:10"));
            $this->artisan('deductions:run-days');
        }
    }

    $installments = $plan->installments()->orderBy('sequence')->get();

    expect($plan->refresh()->status)->toBeInstanceOf(Completed::class)
        ->and($installments->filter(fn (Installment $i): bool => $i->status instanceof MovedToEnd)->pluck('sequence')->all())->toBe([1, 4])
        ->and($installments->last()?->due_month->format('Y-m'))->toBe('2027-02')
        ->and(JournalEntry::query()->where('event_type', LedgerEventType::DeductionFailed)->count())->toBe(2) // one per book, October only
        ->and(Journeys::balanceOf($customer, A::CustomerReceivables))->toBe(0)
        ->and(Journeys::balanceOf($customer, A::OverdueCustomerReceivables))->toBe(0)
        ->and(Journeys::accountBalance($bank, A::InstallmentsInArrears))->toBe(0)
        ->and(Journeys::accountBalance($bank, A::ArrearsContra))->toBe(0)
        ->and(Journeys::booksBalance('merchant', 'bank'))->toBeTrue();
});
