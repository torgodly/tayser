<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Data\Billing\AssistantAlert;
use App\Data\Ledger\LedgerPeriod;
use App\Enums\Billing\AssistantAlertType;
use App\Enums\Ledger\SaleType;
use App\Models\MerchantPayment;
use App\Models\ShareAccrual;
use App\Models\TayserInvoice;
use App\States\Billing\Overdue;
use App\States\Billing\PendingVerification;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * The accounting assistant's rules (rules.md R8.5, ADR plan §8): the books against the invoices
 * (what is owed), the books against the accruals (what is not billed yet), the bank's transfers
 * against the collected installments of the month (store view), then the late items.
 */
final readonly class ShareReconciliation
{
    public function __construct(private ShareBookFigures $figures) {}

    /**
     * @return list<AssistantAlert>
     */
    public function reconcile(CarbonImmutable $period): array
    {
        $merchant = $this->figures->merchant;
        $invoiced = (int) $merchant->tayserInvoices()->billed()->sum('total_amount');
        $paid = (int) $merchant->merchantPayments()->whereNotNull('applied_at')->sum('amount');
        $unbilled = (int) ShareAccrual::query()->whereBelongsTo($merchant)->notReversed()->notInvoiced()->sum('share_amount');

        return array_values(array_filter([
            $this->compare(AssistantAlertType::ReceivableMismatch, Lyd::ofDirham($invoiced - $paid), $this->figures->balance($this->figures->owed())),
            $this->compare(AssistantAlertType::UnbilledMismatch, Lyd::ofDirham($unbilled), $this->figures->balance($this->figures->unbilled())),
            $this->transfers($period),
        ]));
    }

    /**
     * @return list<AssistantAlert>
     */
    public function lateItems(CarbonImmutable $today): array
    {
        $merchant = $this->figures->merchant;
        $alerts = $merchant->tayserInvoices()->whereState('status', Overdue::class)->orderBy('period_start')->get()
            ->map(fn (TayserInvoice $invoice): AssistantAlert => new AssistantAlert(
                AssistantAlertType::InvoiceOverdue, actual: $invoice->remaining(), reference: $invoice->reference,
                days: (int) CarbonImmutable::parse($invoice->due_on->toDateString(), $today->getTimezone())->diffInDays($today),
            ))->all();

        if ($this->figures->merchantView) {
            return array_values($alerts);
        }

        $late = $merchant->merchantPayments()->whereState('status', PendingVerification::class)->where('verify_by', '<', now())->get();
        $unapplied = $merchant->merchantPayments()->unapplied()->get();

        return [
            ...$alerts,
            ...$late->map(fn (MerchantPayment $payment): AssistantAlert => new AssistantAlert(AssistantAlertType::PaymentVerificationLate, actual: $payment->amount(), reference: $payment->reference))->all(),
            ...$unapplied->map(fn (MerchantPayment $payment): AssistantAlert => new AssistantAlert(AssistantAlertType::PaymentUnapplied, actual: $payment->amount(), reference: $payment->reference))->all(),
        ];
    }

    private function transfers(CarbonImmutable $period): ?AssistantAlert
    {
        $figure = $this->figures->transfers(LedgerPeriod::month($period));

        if ($figure === null) {
            return null;
        }

        $collected = (int) ShareAccrual::query()->whereBelongsTo($this->figures->merchant)->notReversed()
            ->where('sale_type', SaleType::Installment)
            ->where('accrued_on', '>=', $period->toDateString())->where('accrued_on', '<', $period->addMonth()->toDateString())
            ->sum('base_amount');

        return $this->compare(AssistantAlertType::TransfersMismatch, Lyd::ofDirham($collected), $this->figures->balance($figure));
    }

    private function compare(AssistantAlertType $type, Lyd $expected, Lyd $actual): ?AssistantAlert
    {
        return $expected->equals($actual) ? null : new AssistantAlert($type, $expected, $actual);
    }
}
