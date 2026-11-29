<?php

declare(strict_types=1);

namespace App\Data\Orders;

use App\Data\Catalog\CustomerPriceQuote;
use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Bundle;
use App\Models\ProductVariant;
use App\Support\Money\Lyd;
use LogicException;

/**
 * A reviewed cart line, priced now: the snapshot an order line stores (ADR 0002 §7). A bundle line
 * carries the bundle, its prices and plan lengths, and the variant picked for each of its products.
 */
final readonly class PlannedLine
{
    /**
     * @param  list<Lyd>|null  $schedule  the line's installments, null for cash
     * @param  list<ProductVariant>  $components  a bundle line's variants, one per bundle product
     */
    public function __construct(
        public ?ProductVariant $variant,
        public int $quantity,
        public PaymentType $paymentType,
        public CustomerPriceQuote $quote,
        public ?array $schedule = null,
        public ?Bundle $bundle = null,
        public array $components = [],
    ) {}

    /**
     * The plan lengths the line allows: the product's, or the bundle's own.
     *
     * @return list<PlanDuration>
     */
    public function allowedMonths(): array
    {
        return $this->bundle?->planDurations() ?? $this->variant()->product->allowedPlanDurations();
    }

    public function variant(): ProductVariant
    {
        return $this->variant ?? throw new LogicException('A bundle line has no single variant.');
    }

    public function unitPrice(): Lyd
    {
        $price = $this->paymentType === PaymentType::Installment ? $this->quote->installmentPrice : $this->quote->cashPrice;

        return $price ?? Lyd::zero();
    }

    public function lineTotal(): Lyd
    {
        return $this->unitPrice()->multipliedBy($this->quantity);
    }

    /**
     * This line priced under a plan, with its own schedule.
     */
    public function withPlan(PlanDuration $months): self
    {
        return new self($this->variant, $this->quantity, $this->paymentType, $this->quote, $this->lineTotal()->installments($months), $this->bundle, $this->components);
    }

    /**
     * The regular monthly installment (the first), or zero for cash.
     */
    public function monthly(): Lyd
    {
        return $this->schedule === null ? Lyd::zero() : $this->schedule[0];
    }

    /**
     * What the line holds of the customer's capacity: its largest installment.
     */
    public function capacityAmount(): Lyd
    {
        if ($this->schedule === null) {
            return Lyd::zero();
        }

        $last = $this->schedule[count($this->schedule) - 1];

        return $last->isGreaterThan($this->schedule[0]) ? $last : $this->schedule[0];
    }

    /**
     * The line's snapshot (ADR 0002 §7): both customer prices are stored whichever way the
     * customer pays, from the merchant prices and the rate at confirmation; a bundle line takes
     * the bundle's name and prices (its items are stored as components).
     *
     * @return array<string, mixed>
     */
    public function itemAttributes(int $rateBps, ?PlanDuration $months): array
    {
        $merchant = $this->bundle->merchant ?? $this->variant()->product->merchant;
        $rate = $merchant->rate();
        $installment = $this->bundle !== null ? $this->bundle->merchantInstallmentPrice() : $this->variant()->merchantInstallmentPrice();
        $cash = $this->bundle !== null ? $this->bundle->merchantCashPrice() : $this->variant()->merchantCashPrice();
        $options = $this->bundle === null ? $this->variant()->optionsLabel() : '';

        return [
            'name' => $this->bundle->name ?? $this->variant()->product->name,
            'options' => $options === '' ? null : $options,
            'quantity' => $this->quantity,
            'rate_bps' => $rateBps,
            'merchant_installment_unit_amount' => $installment?->dirham(),
            'merchant_cash_unit_amount' => $cash?->dirham(),
            'customer_installment_unit_amount' => $installment?->withMarkup($rate)->dirham(),
            'customer_cash_unit_amount' => $cash?->withMarkup($rate->half())->dirham(),
            'unit_amount' => $this->unitPrice()->dirham(),
            'line_amount' => $this->lineTotal()->dirham(),
            'plan_months' => $months,
            'monthly_amount' => $this->schedule === null ? null : $this->monthly()->dirham(),
            'schedule' => $this->schedule === null ? null : array_map(fn (Lyd $amount): int => $amount->dirham(), $this->schedule),
            'status' => OrderItemStatus::Pending,
        ];
    }
}
