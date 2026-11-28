<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Catalog\ProductReportStatus;
use App\Enums\Catalog\ProductReportType;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The reporter is a customer (a Shopper): pass one with `->for($customer, 'reporter')`.
 *
 * @extends Factory<ProductReport>
 */
class ProductReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'reporter_type' => 'user',
            'reporter_id' => User::factory(),
            'type' => ProductReportType::Price,
            'note' => 'السعر أعلى من المحلات الأخرى بكثير',
            'status' => ProductReportStatus::Open,
        ];
    }

    public function dismissed(): static
    {
        return $this->state(['status' => ProductReportStatus::Dismissed, 'resolved_at' => now()]);
    }
}
