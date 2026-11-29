<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Actions\Identity\IssueOtpChallenge;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Locale;
use App\Enums\Plans\PlanDuration;
use App\Models\Customer;
use App\Models\SaleSession;
use App\Support\Orders\OrderCapacity;
use App\Support\Sales\CustomerSession;
use App\Support\Sales\SaleCart;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS4-01): the customer picks a plan for the in-store cart in their app. The plan
 * must be offered and fit the customer's capacity; a confirmation code is then texted.
 */
class ChooseSaleSessionPlan
{
    use AsAction;

    public function __construct(private readonly SaleCart $cart, private readonly OrderCapacity $capacity) {}

    public function handle(Customer $customer, SaleSession $session, PlanDuration $months): SaleSession
    {
        return DB::transaction(function () use ($customer, $session, $months): SaleSession {
            $locked = CustomerSession::lockFor($customer, $session);
            $this->capacity->ensureAffordable($customer, [$this->cart->planned($locked, $months)]);

            $locked->forceFill(['plan_months' => $months]);
            $locked->otpChallenge()->associate(IssueOtpChallenge::run($customer->phone, OtpPurpose::OrderConfirmation, Locale::Arabic->value));
            $locked->save();

            return $locked;
        });
    }
}
