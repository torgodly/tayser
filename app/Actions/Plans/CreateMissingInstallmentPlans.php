<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Enums\Orders\PaymentType;
use App\Models\Order;
use App\States\Orders\OrderStatus\Completed;
use App\States\Orders\OrderStatus\Delivered;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A safety net for the OrderDelivered listener: any delivered installment order still without a
 * plan gets one (docs/domain.md §8.4). Scheduled hourly; idempotent, as plan creation is.
 */
class CreateMissingInstallmentPlans
{
    use AsAction;

    public string $commandSignature = 'plans:create-missing';

    public string $commandDescription = 'Create the installment plans of delivered orders that have none.';

    public function handle(): int
    {
        $created = 0;

        Order::query()->where('payment_type', PaymentType::Installment)
            ->whereState('status', [Delivered::class, Completed::class])
            ->whereDoesntHave('installmentPlan')
            ->lazyById(100)
            ->each(function (Order $order) use (&$created): void {
                $created += CreateInstallmentPlan::run($order) === null ? 0 : 1;
            });

        return $created;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Created {$this->handle()} installment plan(s).");
    }
}
