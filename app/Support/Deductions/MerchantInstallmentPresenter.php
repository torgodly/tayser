<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Models\Installment;
use App\Models\OrderItem;
use App\Support\Phone\LibyanPhone;

/**
 * The store's installment rows (MW-6.0) and schedule lines (MW-6.2): the collection row plus what the store may see of
 * the customer (abbreviated name, masked phone, never a salary, limit or account), the product, whether the customer
 * moved their salary to another bank, and the installment's days: when it was collected, its month's deduction and
 * retry days, and the month it moved to when it failed twice. Needs plan.customer, plan.bank, plan.order.items and
 * movedTo loaded.
 */
final class MerchantInstallmentPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function row(Installment $installment): array
    {
        $customer = $installment->plan->customer;
        /** @var OrderItem|null $item */
        $item = $installment->plan->order->items->first();

        return [
            ...CollectionPresenter::installment($installment, false),
            ...self::timing($installment),
            'phone' => LibyanPhone::mask($customer->phone),
            'product' => $item?->name,
            'salary_moved' => $customer->salary_transferred_at !== null,
            'plan_last_month' => $installment->plan->ends_on->format('Y-m'),
        ];
    }

    /**
     * @return array{deducted_at: string|null, deduct_on: string, retry_on: string, moved_to: array{sequence: int, due_month: string}|null}
     */
    public static function timing(Installment $installment): array
    {
        $bank = $installment->plan->bank;
        $movedTo = $installment->movedTo;

        return [
            'deducted_at' => $installment->deducted_at?->toIso8601String(),
            'deduct_on' => DeductionCalendar::deductionDate($bank, $installment->due_month)->toDateString(),
            'retry_on' => DeductionCalendar::retryDate($bank, $installment->due_month)->toDateString(),
            'moved_to' => $movedTo === null ? null : ['sequence' => $movedTo->sequence, 'due_month' => $movedTo->due_month->format('Y-m')],
        ];
    }
}
