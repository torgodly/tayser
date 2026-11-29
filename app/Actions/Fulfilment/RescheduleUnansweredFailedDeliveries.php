<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentNotice;
use App\Models\Delivery;
use App\States\Fulfilment\DeliveryStatus\Failed;
use App\Support\Fulfilment\DeliveryFlow;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A customer who did not choose within 24 hours of a failed delivery keeps the delivery: a
 * second attempt opens without a slot («بانتظار سائق») and the branch is told to arrange it with
 * the customer. Scheduled every 15 minutes; idempotent, since a rescheduled attempt is no longer
 * failed.
 */
class RescheduleUnansweredFailedDeliveries
{
    use AsAction;

    public string $commandSignature = 'fulfilment:reschedule-unanswered';

    public string $commandDescription = 'Open a second delivery attempt when the customer did not choose within 24 hours.';

    public function handle(): int
    {
        $rescheduled = 0;

        Delivery::query()->whereState('status', Failed::class)->whereNotNull('customer_choice_by')->where('customer_choice_by', '<=', now())
            ->with('order')->chunkById(100, function ($attempts) use (&$rescheduled): void {
                foreach ($attempts as $attempt) {
                    $rescheduled += $this->reschedule($attempt) ? 1 : 0;
                }
            });

        return $rescheduled;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Rescheduled {$this->handle()} delivery attempt(s).");
    }

    private function reschedule(Delivery $attempt): bool
    {
        return DB::transaction(function () use ($attempt): bool {
            $order = OrderLifecycle::lock($attempt->order);
            $locked = Delivery::query()->lockForUpdate()->findOrFail($attempt->id);

            if (! $locked->status instanceof Failed || $locked->customer_choice_by === null || $locked->customer_choice_by->isFuture()) {
                return false;
            }

            DeliveryFlow::reschedule($order, $locked, null, null);
            NotifyFulfilmentTeam::run($order, FulfilmentNotice::ChoiceLapsed);

            return true;
        });
    }
}
