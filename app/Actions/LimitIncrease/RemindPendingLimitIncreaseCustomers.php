<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\AwaitingCustomer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Texts customers who have not answered a request, every 12 hours while their 48 hours run (MW-8.2):
 * the 12-hour gap counts the first text and the store's own reminders. Scheduled hourly; a re-run
 * within 12 hours sends nothing.
 */
class RemindPendingLimitIncreaseCustomers
{
    use AsAction;

    public string $commandSignature = 'limit-increase:remind-customers';

    public string $commandDescription = 'Remind customers to answer limit-increase requests, at most once every 12 hours.';

    public function handle(): int
    {
        $threshold = now()->subHours(LimitIncreaseRequest::REMINDER_INTERVAL_HOURS);
        $reminded = 0;

        LimitIncreaseRequest::query()
            ->where('status', AwaitingCustomer::$name)
            ->where('customer_deadline_at', '>', now())
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $never) => $never->whereNull('last_reminded_at')->where('created_at', '<=', $threshold))
                ->orWhere('last_reminded_at', '<=', $threshold))
            ->select('id')
            ->chunkById(100, function ($requests) use (&$reminded): void {
                foreach ($requests as $request) {
                    $reminded += $this->remind($request) ? 1 : 0;
                }
            });

        return $reminded;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Reminded {$this->handle()} customer(s).");
    }

    private function remind(LimitIncreaseRequest $request): bool
    {
        try {
            RemindLimitIncreaseCustomer::run(null, $request);

            return true;
        } catch (LimitIncreaseRefused) {
            return false;
        }
    }
}
