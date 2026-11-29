<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Billing\PaymentMethod;
use App\Exceptions\Billing\BillingRefused;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Support\Billing\BillingCalendar;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

/**
 * A payment of Tayser's share as a person enters it (rules.md R5.5, A-7.1, MW-7.2): the store, the
 * amount, the date it was paid, how, its reference (required except for cash), the invoice it
 * names (none for a transfer without an invoice number, GS8-05) and an optional receipt image.
 */
final readonly class MerchantPaymentDetails
{
    public function __construct(
        public Merchant $merchant,
        public Lyd $amount,
        public PaymentMethod $method,
        public CarbonImmutable $paidOn,
        public ?string $reference = null,
        public ?TayserInvoice $invoice = null,
        public ?UploadedFile $receipt = null,
    ) {}

    /**
     * Refuses an entry the rules do not allow, before anything is stored.
     */
    public function validate(): void
    {
        $refusal = match (true) {
            ! $this->amount->isGreaterThan(Lyd::zero()) => BillingRefusalReason::InvalidAmount,
            ! in_array($this->method, PaymentMethod::manual(), true) => BillingRefusalReason::ManualMethodOnly,
            $this->method !== PaymentMethod::Cash && trim((string) $this->reference) === '' => BillingRefusalReason::ReferenceRequired,
            mb_strlen((string) $this->reference) > 64 => BillingRefusalReason::ReferenceRequired,
            $this->paidOn->toDateString() > BillingCalendar::today()->toDateString() => BillingRefusalReason::PaymentDateInFuture,
            $this->invoice !== null && $this->invoice->merchant_id !== $this->merchant->id => BillingRefusalReason::InvoiceOfAnotherMerchant,
            $this->invoice !== null && ! $this->invoice->isOpen() => BillingRefusalReason::InvoiceNotOpen,
            default => null,
        };

        if ($refusal !== null) {
            throw new BillingRefused($refusal);
        }
    }

    public function trimmedReference(): ?string
    {
        $reference = trim((string) $this->reference);

        return $reference === '' ? null : $reference;
    }
}
