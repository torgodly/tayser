<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Data\Deductions\CollectionPage;
use App\Enums\Identity\Portal;
use App\Models\Installment;
use App\Models\MerchantTransfer;
use App\Models\User;
use App\Support\Deductions\CollectionPresenter;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One monthly transfer (B-6.1 drawer, MW-6.3 «تفاصيل تحويل»): its amount, status (a paused one with
 * its reason, GS8-02), the bank's reference, how many of its installments were collected on the
 * second attempt («منها بعد محاولة ثانية»), and a page of the installments it pays. The store sees
 * its customers by abbreviated name only.
 */
class ShowMerchantTransfer
{
    use AsAction;

    public function handle(User $actor, MerchantTransfer $transfer, int $perPage = 50): CollectionPage
    {
        Gate::forUser($actor)->authorize('view', $transfer);
        $forBank = $actor->portal() !== Portal::Merchant;
        $transfer->loadMissing(['merchant', 'bank']);

        $items = $transfer->installments()->with(['plan.customer', 'plan.order', 'plan.merchant'])->orderBy('id')
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (Installment $installment): array => CollectionPresenter::installment($installment, $forBank));

        return new CollectionPage([
            'transfer' => CollectionPresenter::transfer($transfer, $forBank),
            'second_attempt_count' => $transfer->installments()->where('attempts', '>', 1)->count(),
        ], $items);
    }
}
