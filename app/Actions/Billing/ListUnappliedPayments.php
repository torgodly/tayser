<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\UnappliedPaymentRow;
use App\Models\MerchantPayment;
use App\Models\TayserInvoice;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Payments that came without an invoice number and wait for Tayser finance to match them (GS8-05,
 * A7-04 «نقترح الفاتورة المفتوحة»), oldest first, each with a suggested invoice. Eager loaded with the
 * store's open invoices (no N+1).
 */
class ListUnappliedPayments
{
    use AsAction;

    public const int MAX_PER_PAGE = 50;

    /**
     * @return LengthAwarePaginator<int, UnappliedPaymentRow>
     */
    public function handle(User $actor, int $page = 1, int $perPage = 20): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('manageReceivables', TayserInvoice::class);

        $payments = MerchantPayment::query()->unapplied()
            ->with(['merchant.tayserInvoices' => fn ($invoices) => $invoices->open()->orderBy('period_start'), 'media'])
            ->orderBy('paid_on')->orderBy('id')
            ->paginate(max(1, min($perPage, self::MAX_PER_PAGE)), ['*'], 'page', max(1, $page));

        return $payments->through(function (MerchantPayment $payment): UnappliedPaymentRow {
            $open = $payment->merchant->tayserInvoices->values();
            $exact = $open->first(fn (TayserInvoice $invoice): bool => $invoice->total_amount - $invoice->paid_amount === $payment->amount);

            return new UnappliedPaymentRow($payment, array_values($open->all()), $exact ?? $open->first());
        });
    }
}
