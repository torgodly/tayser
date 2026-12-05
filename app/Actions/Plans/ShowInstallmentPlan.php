<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Enums\Identity\Portal;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\User;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\Support\Deductions\CollectionPresenter;
use App\Support\Deductions\MerchantInstallmentPresenter;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A customer's plan (MW-6.2 «أقساط زبون», B-5.3 drawer): every installment by month with its
 * status, a moved one shown with the month the plan grew by, what is paid and what remains, and
 * whether the customer moved their salary (no new purchases; the bank follows up), the product, the
 * plan's first last month (before any move) and each installment's days (collected, deduction,
 * retry, the month a failed one moved to). The store sees the abbreviated name only, never the
 * salary or the available limit.
 */
class ShowInstallmentPlan
{
    use AsAction;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, InstallmentPlan $plan): array
    {
        Gate::forUser($actor)->authorize('view', $plan);
        $plan->loadMissing(['customer', 'order.items', 'merchant', 'bank']);
        $installments = $plan->installments()->with(['deductionAttempts', 'movedTo'])->orderBy('sequence')->get();
        $installments->each(fn (Installment $installment): Installment => $installment->setRelation('plan', $plan));
        $forBank = $actor->portal() !== Portal::Merchant;

        return [
            'public_id' => $plan->public_id,
            'order_reference' => $plan->order->reference,
            'product' => $plan->order->items->first()?->name,
            'customer' => $forBank ? $plan->customer->name : $plan->customer->shopperDisplayName(),
            'merchant' => $plan->merchant->trade_name,
            'status' => $plan->status->getValue(),
            'status_label' => $plan->status->label(),
            'months' => $plan->months,
            'months_now' => $installments->reject(fn (Installment $installment): bool => $installment->status instanceof MovedToEnd)->count(),
            'starts_on' => $plan->starts_on->toDateString(),
            'ends_on' => $plan->ends_on->toDateString(),
            'first_ends_on' => $plan->starts_on->copy()->addMonthsNoOverflow($plan->months - 1)->toDateString(),
            'total_amount' => $plan->total_amount,
            'paid_amount' => (int) $installments->filter(fn (Installment $installment): bool => $installment->status->isCollected())->sum('amount'),
            'remaining_amount' => (int) $installments->filter(fn (Installment $installment): bool => $installment->status->isOpen())->sum('amount'),
            'moved_count' => $installments->filter(fn (Installment $installment): bool => $installment->status instanceof MovedToEnd)->count(),
            'salary_moved' => $plan->customer->salary_transferred_at !== null,
            'installments' => $installments->map(fn (Installment $installment): array => [
                ...CollectionPresenter::installment($installment, $forBank), ...MerchantInstallmentPresenter::timing($installment),
            ])->all(),
        ];
    }
}
