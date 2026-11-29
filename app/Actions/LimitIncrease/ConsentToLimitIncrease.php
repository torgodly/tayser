<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingCustomer;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\LimitIncrease\LimitIncreaseNotifier;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS4-04): the customer consents in the app within 48 hours, and the request goes to
 * their bank, which then has 48 hours to decide. The bank's limit officers are told.
 */
class ConsentToLimitIncrease
{
    use AsAction;

    public function handle(Customer $customer, LimitIncreaseRequest $request): LimitIncreaseRequest
    {
        if ($request->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($request): LimitIncreaseRequest {
            $locked = LockedLimitIncrease::in($request, AwaitingCustomer::class);

            if (! $locked->customer_deadline_at->isFuture()) {
                throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::DeadlinePassed);
            }

            $locked->forceFill(['customer_responded_at' => now(), 'bank_deadline_at' => now()->addHours(LimitIncreaseRequest::BANK_HOURS)]);
            $locked->status->transitionTo(AtBank::class);

            LimitIncreaseAudit::record(AuditEvent::LimitIncreaseConsented, null, $locked, $locked->bank, AwaitingCustomer::$name);
            LimitIncreaseNotifier::bankDeciders($locked, LimitIncreaseAlert::ArrivedAtBank);

            return $locked;
        });
    }
}
