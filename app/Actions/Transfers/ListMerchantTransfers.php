<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Data\Deductions\CollectionPage;
use App\Models\Installment;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\Models\User;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Transfers\MerchantTransferStatus\MerchantTransferStatus;
use App\States\Transfers\MerchantTransferStatus\Received;
use App\Support\Deductions\CollectionPresenter;
use App\Support\Deductions\DeductionCalendar;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's bank transfers (MW-6.3, GS8-01): the KPIs (the monthly average of the last three
 * transfers, the last transfer, this year's total, the next transfer, its installments and its
 * expected date) and a page of the monthly transfers, newest first, a late or paused one with its reason (GS8-02).
 */
class ListMerchantTransfers
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, int $perPage = 12): CollectionPage
    {
        Gate::forUser($actor)->authorize('viewMerchant', [MerchantTransfer::class, $merchant]);

        $received = $merchant->merchantTransfers()->whereState('status', Received::class);
        $lastThree = (clone $received)->orderByDesc('received_at')->orderByDesc('id')->take(3)->pluck('amount');
        $last = (clone $received)->orderByDesc('received_at')->orderByDesc('id')->first();
        $next = $merchant->merchantTransfers()->whereIn('status', MerchantTransferStatus::openValues())->orderBy('scheduled_on')->orderBy('id')->first();
        $yearStart = DeductionCalendar::today()->startOfYear()->utc();

        $items = $merchant->merchantTransfers()->with(['merchant', 'bank'])->orderByDesc('month')->orderByDesc('id')
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (MerchantTransfer $transfer): array => CollectionPresenter::transfer($transfer, false));

        return new CollectionPage([
            'monthly_average' => $lastThree->isEmpty() ? 0 : intdiv((int) $lastThree->sum(), $lastThree->count()),
            'last_transfer' => $last === null ? null : ['amount' => $last->amount, 'received_at' => $last->received_at?->toIso8601String()],
            'this_year' => (int) (clone $received)->where('received_at', '>=', $yearStart)->sum('amount'),
            'next_transfer' => $next === null ? $this->forecast($merchant) : [
                'amount' => $next->amount, 'installment_count' => $next->installment_count, 'expected_on' => $next->scheduled_on->toDateString(),
                'status' => $next->status->getValue(), 'paused_reason' => $next->paused_reason?->value,
            ],
        ], $items);
    }

    /**
     * Before the month's transfer is prepared: what has been deducted and not yet transferred, and the bank's transfer
     * day after the oldest of those months (1 December for November).
     *
     * @return array{amount: int, installment_count: int, expected_on: string|null, status: null, paused_reason: null}
     */
    private function forecast(Merchant $merchant): array
    {
        $pending = Installment::query()->ofMerchant($merchant)->whereState('status', Deducted::class)->whereNull('merchant_transfer_id');
        $oldest = (clone $pending)->with('plan.bank')->orderBy('due_month')->orderBy('id')->first();

        return [
            'amount' => (int) (clone $pending)->sum('amount'),
            'installment_count' => (clone $pending)->count(),
            'expected_on' => $oldest === null ? null : DeductionCalendar::transferDate($oldest->plan->bank, $oldest->due_month)->toDateString(),
            'status' => null,
            'paused_reason' => null,
        ];
    }
}
