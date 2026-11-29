<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Enums\Sales\SaleSessionOutcome;
use App\Models\Customer;
use App\Models\SaleSession;
use App\States\Customers\Active;
use App\States\Sales\SaleSessionStatus\Cart;
use App\Support\Sales\SaleLinking;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * MW-1.2 «الزبون قيد التفعيل»: the cart stays saved for a customer waiting for the bank, and is sent to their app as
 * soon as they are activated. Each open sale whose named customer is now active is checked again exactly as a link
 * by phone (SaleLinking): within the limit it goes to the customer with 30 minutes to confirm; any other outcome
 * (over the limit, blocked) is recorded for the seller. Sales older than WINDOW_DAYS are left alone. Scheduled every
 * minute; idempotent (the outcome is re-read under the session lock).
 */
class SendSalesAwaitingActivation
{
    use AsAction;

    public const int WINDOW_DAYS = 7;

    public string $commandSignature = 'sales:send-awaiting-activation';

    public string $commandDescription = 'Send in-store carts to customers the bank has activated since.';

    public function __construct(private readonly SaleLinking $linking) {}

    public function handle(): int
    {
        $sent = 0;

        SaleSession::query()->whereState('status', Cart::class)->where('outcome', SaleSessionOutcome::PendingActivation)
            ->where('created_at', '>=', now()->subDays(self::WINDOW_DAYS))
            ->whereHas('customer', fn (Builder $customer) => $customer->whereState('status', Active::class))
            ->chunkById(100, function ($sessions) use (&$sent): void {
                foreach ($sessions as $session) {
                    $sent += $this->send($session) ? 1 : 0;
                }
            });

        return $sent;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Sent {$this->handle()} sale(s) to customers activated since.");
    }

    private function send(SaleSession $session): bool
    {
        return DB::transaction(function () use ($session): bool {
            $locked = SaleSession::query()->with(['branch', 'merchant'])->lockForUpdate()->findOrFail($session->id);
            $customer = $locked->customer_id === null ? null : Customer::query()->find($locked->customer_id);

            if (! $locked->status instanceof Cart || $locked->outcome !== SaleSessionOutcome::PendingActivation || ! $customer?->status instanceof Active) {
                return false;
            }

            $check = $this->linking->check($locked, $customer);
            $this->linking->apply($locked, $customer, $check);

            return $check->sentToCustomer();
        });
    }
}
