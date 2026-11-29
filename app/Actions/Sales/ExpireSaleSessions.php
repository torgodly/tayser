<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Enums\Orders\OrderNotice;
use App\Enums\Sales\SaleSessionOutcome;
use App\Models\SaleSession;
use App\Notifications\Orders\OrderNotification;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use App\States\Sales\SaleSessionStatus\Expired;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Expires in-store sales the customer did not confirm within 30 minutes (MW-1.2 «انتهت مهلة
 * التأكيد»); nothing was reserved, and the seller is told. Scheduled every minute; idempotent.
 */
class ExpireSaleSessions
{
    use AsAction;

    public string $commandSignature = 'sales:expire-sessions';

    public string $commandDescription = 'Expire in-store sales not confirmed within 30 minutes.';

    public function handle(): int
    {
        $expired = 0;

        SaleSession::query()->whereState('status', AwaitingCustomer::class)->where('confirm_by', '<=', now())
            ->chunkById(100, function ($sessions) use (&$expired): void {
                foreach ($sessions as $session) {
                    $expired += $this->expire($session) ? 1 : 0;
                }
            });

        return $expired;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Expired {$this->handle()} sale session(s).");
    }

    private function expire(SaleSession $session): bool
    {
        return DB::transaction(function () use ($session): bool {
            $locked = SaleSession::query()->with(['seller', 'customer'])->lockForUpdate()->findOrFail($session->id);

            if (! $locked->status instanceof AwaitingCustomer || $locked->confirm_by === null || $locked->confirm_by->isFuture()) {
                return false;
            }

            $locked->forceFill(['outcome' => SaleSessionOutcome::Expired, 'closed_at' => now()]);
            $locked->status->transitionTo(Expired::class);
            $locked->seller->notify(OrderNotification::aboutSale(OrderNotice::SaleExpired, $locked));

            return true;
        });
    }
}
