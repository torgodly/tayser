<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Contracts\Customers\DeductionActivity;
use App\Models\Customer;
use App\Models\DeductionAttempt;
use App\States\Deductions\Exported;
use App\States\Deductions\Reconciled;
use App\States\Deductions\ResultsImported;
use Illuminate\Database\Eloquent\Builder;

/**
 * A deduction is in flight for a customer while one of their installments sits in a batch the bank
 * has received but not yet approved (B3-05: the customer cannot be suspended until its result).
 */
final class PendingDeductionActivity implements DeductionActivity
{
    public function isRunningFor(Customer $customer): bool
    {
        return DeductionAttempt::query()
            ->whereHas('batch', fn (Builder $batch) => $batch->whereIn('status', [Exported::$name, ResultsImported::$name, Reconciled::$name]))
            ->whereHas('installment.plan', fn (Builder $plan) => $plan->whereBelongsTo($customer))
            ->exists();
    }
}
