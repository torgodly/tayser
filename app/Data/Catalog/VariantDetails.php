<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Support\Money\Lyd;

/**
 * A variant's options (e.g. colour and capacity), SKU and optional merchant price overrides
 * (MW-2.1 «الخيارات والمخزون»).
 */
final readonly class VariantDetails
{
    /**
     * @param  array<string, string>  $options
     */
    public function __construct(
        public array $options,
        public ?string $sku = null,
        public ?Lyd $merchantInstallmentPrice = null,
        public ?Lyd $merchantCashPrice = null,
        public int $position = 0,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'options' => $this->options,
            'sku' => $this->sku === null || trim($this->sku) === '' ? null : trim($this->sku),
            'merchant_installment_amount' => $this->merchantInstallmentPrice?->dirham(),
            'merchant_cash_amount' => $this->merchantCashPrice?->dirham(),
            'position' => $this->position,
        ];
    }
}
