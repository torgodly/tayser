<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseMessage;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\Withdrawn;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store withdraws a request the customer has not answered yet (MW-8.2 «سحب الطلب»): it is
 * cancelled for the customer, who is told, and never reaches the bank. Once the customer consented
 * the bank holds it and the store has no action (MW-8.2 «عند المصرف»).
 */
class WithdrawLimitIncreaseRequest
{
    use AsAction;

    public function handle(User $actor, LimitIncreaseRequest $request): LimitIncreaseRequest
    {
        Gate::forUser($actor)->authorize('follow', $request);

        return DB::transaction(function () use ($actor, $request): LimitIncreaseRequest {
            $locked = LockedLimitIncrease::in($request, AwaitingCustomer::class);
            $locked->forceFill(['closed_at' => now()]);
            $locked->status->transitionTo(Withdrawn::class);

            LimitIncreaseAudit::record(AuditEvent::LimitIncreaseWithdrawn, $actor, $locked, $locked->merchant, AwaitingCustomer::$name);
            NotifyCustomer::run($locked->customer, LimitIncreaseMessage::Withdrawn, ['store' => $locked->merchant->displayName()]);

            return $locked;
        });
    }
}
