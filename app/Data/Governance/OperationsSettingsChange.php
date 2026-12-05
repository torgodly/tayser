<?php

declare(strict_types=1);

namespace App\Data\Governance;

use App\Settings\OperationsSettings;
use InvalidArgumentException;

/**
 * The full set of operations settings to apply (ADR 0006 «Operations settings»).
 */
final readonly class OperationsSettingsChange
{
    public function __construct(
        public bool $prepareBeforeCustomerConfirms,
        public int $pickupCodeLength,
        public bool $sellersRespondToOrders,
        public bool $sellersSeeProductPrices,
    ) {
        if ($pickupCodeLength < OperationsSettings::PICKUP_CODE_MIN_LENGTH || $pickupCodeLength > OperationsSettings::PICKUP_CODE_MAX_LENGTH) {
            throw new InvalidArgumentException('A pickup code has 4 to 8 digits.');
        }
    }

    /**
     * The values stored now, as a change that would keep them.
     */
    public static function current(OperationsSettings $settings): self
    {
        return new self(
            $settings->prepare_before_customer_confirms,
            $settings->pickup_code_length,
            $settings->sellers_respond_to_orders,
            $settings->sellers_see_product_prices,
        );
    }

    /**
     * @return array{prepare_before_customer_confirms: bool, pickup_code_length: int, sellers_respond_to_orders: bool, sellers_see_product_prices: bool}
     */
    public function toArray(): array
    {
        return [
            'prepare_before_customer_confirms' => $this->prepareBeforeCustomerConfirms,
            'pickup_code_length' => $this->pickupCodeLength,
            'sellers_respond_to_orders' => $this->sellersRespondToOrders,
            'sellers_see_product_prices' => $this->sellersSeeProductPrices,
        ];
    }
}
