<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\LimitIncrease\LimitIncreaseMessage;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\AwaitingCustomer;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Texts the customer again about a request waiting for their consent (MW-8.2 «تذكير»): at most once
 * every 12 hours, counting the first text and the scheduler's reminders, and only before the
 * customer's 48 hours run out. A staff actor comes from the store; null is the scheduler.
 */
class RemindLimitIncreaseCustomer
{
    use AsAction;

    public function handle(?User $actor, LimitIncreaseRequest $request): LimitIncreaseRequest
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('follow', $request);
        }

        return DB::transaction(function () use ($request): LimitIncreaseRequest {
            $locked = LockedLimitIncrease::in($request, AwaitingCustomer::class);

            if (! $locked->customer_deadline_at->isFuture()) {
                throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::DeadlinePassed);
            }

            if ($locked->nextReminderAt()->isFuture()) {
                throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::ReminderTooSoon, availableAt: $locked->nextReminderAt());
            }

            $locked->forceFill(['last_reminded_at' => now(), 'reminder_count' => $locked->reminder_count + 1])->save();
            NotifyCustomer::run($locked->customer, LimitIncreaseMessage::ConsentReminder, [
                'store' => $locked->merchant->displayName(),
                'increase' => $locked->requestedIncrease()->format(),
            ]);

            return $locked;
        });
    }
}
