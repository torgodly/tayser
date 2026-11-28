<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'options' => [],
            'position' => 0,
        ];
    }

    /**
     * @param  array<string, string>  $options
     */
    public function withOptions(array $options): static
    {
        return $this->state(['options' => $options]);
    }

    public function priced(?int $installmentDirham, ?int $cashDirham = null): static
    {
        return $this->state(['merchant_installment_amount' => $installmentDirham, 'merchant_cash_amount' => $cashDirham]);
    }
}
