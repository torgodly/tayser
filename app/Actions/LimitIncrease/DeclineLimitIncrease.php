<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\CustomerRejected;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\LimitIncrease\LimitIncreaseNotifier;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (MW-8.3 «الزبون رفض الطلب»): the customer declines in the app, so the request never
 * reaches the bank; the store is told and may offer a longer plan or a cheaper product. No 30-day
 * wait applies: the bank never decided.
 */
class DeclineLimitIncrease
{
    use AsAction;

    public function handle(Customer $customer, LimitIncreaseRequest $request): LimitIncreaseRequest
    {
        if ($request->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($request): LimitIncreaseRequest {
            $locked = LockedLimitIncrease::in($request, AwaitingCustomer::class);
            $locked->forceFill(['customer_responded_at' => now(), 'closed_at' => now()]);
            $locked->status->transitionTo(CustomerRejected::class);

            LimitIncreaseAudit::record(AuditEvent::LimitIncreaseDeclined, null, $locked, $locked->merchant, AwaitingCustomer::$name);
            LimitIncreaseNotifier::merchant($locked, LimitIncreaseAlert::CustomerDeclined);

            return $locked;
        });
    }
}
