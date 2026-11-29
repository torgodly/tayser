<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Actions\Billing\RestoreInstallmentSelling;
use App\Actions\Ledger\PostLedgerEvent;
use App\Data\Ledger\Events\MerchantPaymentEvent;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\TayserOrganization;
use App\Models\User;
use App\States\Billing\Overdue;
use App\Support\Ledger\LedgerPostings;
use Carbon\CarbonImmutable;
use LogicException;

/**
 * Applies a verified payment: posts «merchant payment recorded» in both books, then spends it on
 * the merchant's open invoices (oldest first). Paying every overdue invoice lifts a dunning
 * suspension of installment selling (rules.md R5.6). Runs inside the caller's transaction with the
 * merchant row locked; a payment is applied once.
 */
final class PaymentApplication
{
    public static function apply(Merchant $lockedMerchant, MerchantPayment $payment, ?User $actor): void
    {
        if ($payment->isApplied() || ! $payment->isVerified()) {
            throw new LogicException('Only a verified payment that was not applied yet can be applied.');
        }

        $payment->forceFill(['applied_at' => now()]);
        $payment->appliedBy()->associate($actor)->save();

        PostLedgerEvent::run(LedgerPostings::merchantPaymentRecorded(new MerchantPaymentEvent(
            merchant: $lockedMerchant,
            tayser: TayserOrganization::current(),
            payment: $payment,
            amount: $payment->amount(),
            at: CarbonImmutable::now(),
            paidInCash: $payment->method->isCash(),
        )));

        self::settle($lockedMerchant, $actor);
    }

    /**
     * Allocates the merchant's credit to its open invoices and lifts the dunning suspension once
     * nothing is overdue any more.
     */
    public static function settle(Merchant $lockedMerchant, ?User $actor): void
    {
        PaymentAllocator::allocate($lockedMerchant);

        if (! $lockedMerchant->sellsOnInstallments() && ! $lockedMerchant->tayserInvoices()->whereState('status', Overdue::class)->exists()) {
            RestoreInstallmentSelling::run($lockedMerchant, $actor);
        }
    }
}
