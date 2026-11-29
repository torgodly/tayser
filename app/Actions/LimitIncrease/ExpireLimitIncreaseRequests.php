<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\States\LimitIncrease\AwaitingCustomer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Closes requests nobody answered in time (MW-8.2 «انتهت المهلة», B4-05, GS4-07): the customer's
 * 48 hours, or the bank's 48 hours after consent. Scheduled hourly; each request expires once, so
 * a re-run finds nothing new.
 */
class ExpireLimitIncreaseRequests
{
    use AsAction;

    public string $commandSignature = 'limit-increase:expire';

    public string $commandDescription = 'Expire limit-increase requests past the customer or bank deadline.';

    public function handle(): int
    {
        $expired = 0;

        LimitIncreaseRequest::query()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $customer) => $customer->where('status', AwaitingCustomer::$name)->where('customer_deadline_at', '<=', now()))
                ->orWhere(fn (Builder $bank) => $bank->whereIn('status', [AtBank::$name, AwaitingBankManager::$name])->where('bank_deadline_at', '<=', now())))
            ->select('id')
            ->chunkById(100, function ($requests) use (&$expired): void {
                foreach ($requests as $request) {
                    $expired += ExpireLimitIncreaseRequest::run($request) ? 1 : 0;
                }
            });

        return $expired;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Expired {$this->handle()} limit-increase request(s).");
    }
}
