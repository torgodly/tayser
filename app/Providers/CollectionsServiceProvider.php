<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Plans\CreateInstallmentPlan;
use App\Contracts\Activation\BankCustomerDirectory;
use App\Contracts\Customers\CommittedObligations;
use App\Contracts\Customers\DeductionActivity;
use App\Events\Orders\OrderDelivered;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\DeductionDiscrepancy;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\MerchantTransfer;
use App\Models\MonthClose;
use App\Models\RiskFlag;
use App\Support\Deductions\PendingDeductionActivity;
use App\Support\Deductions\SimulatedApiBankGateway;
use App\Support\Plans\ActivePlanObligations;
use App\Support\Plans\NetOfTayserDeductionsDirectory;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * The Plans, Deductions and merchant-transfer domains (ADR 0006): they replace the Customers
 * stand-ins for committed installments and running deductions, take Tayser's own installments out
 * of the bank file's deductions, create the plan when an order is delivered, and add their morph
 * aliases. Registered after AppServiceProvider, so its bindings win.
 */
class CollectionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CommittedObligations::class, ActivePlanObligations::class);
        $this->app->bind(DeductionActivity::class, PendingDeductionActivity::class);
        $this->app->bind(BankCustomerDirectory::class, NetOfTayserDeductionsDirectory::class);
        // One simulated bank API per process, so tests and the local simulator can script it.
        $this->app->singleton(SimulatedApiBankGateway::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'installment_plan' => InstallmentPlan::class,
            'installment' => Installment::class,
            'deduction_batch' => DeductionBatch::class,
            'deduction_attempt' => DeductionAttempt::class,
            'deduction_discrepancy' => DeductionDiscrepancy::class,
            'month_close' => MonthClose::class,
            'merchant_transfer' => MerchantTransfer::class,
            'risk_flag' => RiskFlag::class,
        ]);

        Event::listen(OrderDelivered::class, CreateInstallmentPlan::class);
    }
}
