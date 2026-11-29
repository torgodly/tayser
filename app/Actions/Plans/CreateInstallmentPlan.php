<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Actions\Customers\ReleaseCustomerCapacity;
use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Events\Orders\OrderDelivered;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\Models\OrderItem;
use App\States\Orders\OrderStatus\Completed;
use App\States\Orders\OrderStatus\Delivered;
use App\Support\Customers\LockedCustomer;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates the plan of a delivered installment order (docs/domain.md §8.4) from the order's
 * snapshot schedule (ADR 0002 §5, §7), the first installment on the bank's first deduction day
 * after delivery (R3.5). In the same transaction the order lines' capacity holds are released, so
 * the plan's committed installments replace them and capacity is never counted twice or not at all.
 * Lock order: the customer, then the order (the Orders lock order). Idempotent: one plan per order.
 */
class CreateInstallmentPlan
{
    use AsAction;

    public function handle(Order $order): ?InstallmentPlan
    {
        if (! $order->isInstallment()) {
            return null;
        }

        return DB::transaction(function () use ($order): InstallmentPlan {
            // The Orders lock order (ADR 0006 Orders §6): the customer, then the order (wave 3 M4).
            $customer = LockedCustomer::lock((int) Order::query()->whereKey($order->id)->value('customer_id'), ['bank']);
            $locked = Order::query()->with(['items', 'merchant'])->lockForUpdate()->findOrFail($order->id);
            $existing = $locked->installmentPlan()->first();

            if ($existing !== null) {
                return $existing;
            }

            if (! $locked->status instanceof Delivered && ! $locked->status instanceof Completed) {
                throw new LogicException('A plan is created only for a delivered order.');
            }

            $plan = $this->plan($locked, $customer);
            $locked->items->each(fn (OrderItem $item) => ReleaseCustomerCapacity::run($item));

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::InstallmentPlanCreated,
                actor: null,
                organization: $locked->merchant,
                subject: $plan,
                after: ['order' => $locked->reference, 'months' => $plan->months, 'total_amount' => $plan->total_amount, 'starts_on' => $plan->starts_on->toDateString()],
            ));

            return $plan;
        });
    }

    private function plan(Order $order, Customer $customer): InstallmentPlan
    {
        $bank = $customer->bank ?? throw new LogicException('An installment customer has a bank.');
        $schedule = $order->schedule ?? throw new LogicException('An installment order has a schedule.');
        $first = DeductionCalendar::firstDeductionMonth($bank, $order->delivered_at ?? now());
        $last = $first->addMonthsNoOverflow(count($schedule) - 1);

        $plan = new InstallmentPlan([
            'months' => count($schedule),
            'monthly_amount' => $order->monthly_amount ?? $schedule[0],
            'total_amount' => array_sum($schedule),
            'rate_bps' => $order->rate_bps,
            'starts_on' => DeductionCalendar::deductionDate($bank, $first)->toDateString(),
            'ends_on' => DeductionCalendar::deductionDate($bank, $last)->toDateString(),
        ]);
        $plan->order()->associate($order);
        $plan->customer()->associate($customer);
        $plan->merchant()->associate($order->merchant_id);
        $plan->bank()->associate($bank)->save();
        $plan->setRelation('order', $order);

        foreach ($schedule as $index => $amount) {
            $this->installment($plan, $index + 1, $first->addMonthsNoOverflow($index), (int) $amount);
        }

        return $plan;
    }

    private function installment(InstallmentPlan $plan, int $sequence, CarbonImmutable $month, int $amount): Installment
    {
        return $plan->installments()->create([
            'reference' => Installment::referenceFor($plan->reference(), $sequence),
            'sequence' => $sequence,
            'due_month' => $month->toDateString(),
            'original_due_month' => $month->toDateString(),
            'amount' => $amount,
        ]);
    }

    public function asListener(OrderDelivered $event): void
    {
        $this->handle($event->order);
    }
}
