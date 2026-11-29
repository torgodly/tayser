<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentNotice;
use App\Models\Delivery;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Orders\OrderStatus\Ready;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * An order back at the branch that the customer did not collect within 3 days (MW-4.2
 * «تعذّر التوصيل مرتين») is flagged once and the branch team told, so they follow up with the
 * customer. The order itself stays ready: the specs name no cancellation after acceptance.
 * Scheduled hourly; idempotent through `pickup_lapsed_at`.
 */
class FlagLapsedBranchPickups
{
    use AsAction;

    public string $commandSignature = 'fulfilment:flag-lapsed-pickups';

    public string $commandDescription = 'Flag orders not collected within 3 days of returning to the branch.';

    public function handle(): int
    {
        $flagged = 0;

        Delivery::query()->whereState('status', Returned::class)->whereNull('pickup_lapsed_at')
            ->whereNotNull('pickup_by')->where('pickup_by', '<=', now())
            ->with('order')->chunkById(100, function ($attempts) use (&$flagged): void {
                foreach ($attempts as $attempt) {
                    $flagged += $this->flag($attempt) ? 1 : 0;
                }
            });

        return $flagged;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Flagged {$this->handle()} uncollected order(s).");
    }

    private function flag(Delivery $attempt): bool
    {
        return DB::transaction(function () use ($attempt): bool {
            $locked = Delivery::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($locked->pickup_lapsed_at !== null || ! $attempt->order->status instanceof Ready) {
                return false;
            }

            $locked->forceFill(['pickup_lapsed_at' => now()])->save();
            NotifyFulfilmentTeam::run($attempt->order, FulfilmentNotice::PickupWindowLapsed);

            return true;
        });
    }
}
