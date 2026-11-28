<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductVariant;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\Published;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;

/**
 * Products default to a draft priced like the rules' example (3,750.00 on installments,
 * 3,600.00 cash) with every plan length allowed and no variants; `withVariant()` adds one.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'category_id' => Category::factory(),
            'name' => fake()->unique()->words(3, true),
            'merchant_installment_amount' => 3_750_000,
            'merchant_cash_amount' => 3_600_000,
            'allowed_plan_months' => PlanDuration::cases(),
            'status' => Draft::class,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => Published::class, 'published_at' => now()]);
    }

    public function archived(): static
    {
        return $this->state(['status' => Archived::class, 'archived_at' => now()]);
    }

    public function hiddenByTayser(string $reason = 'Misleading price'): static
    {
        return $this->state(['hidden_by_tayser_at' => now(), 'hidden_reason' => $reason]);
    }

    public function priced(int $installmentDirham, ?int $cashDirham = null): static
    {
        return $this->state(['merchant_installment_amount' => $installmentDirham, 'merchant_cash_amount' => $cashDirham]);
    }

    /**
     * Adds one variant, stocked at the branch when one is given.
     */
    public function withVariant(?Branch $branch = null, int $quantity = 10, int $reserved = 0): static
    {
        return $this->afterCreating(function (Product $product) use ($branch, $quantity, $reserved): void {
            $variant = ProductVariant::factory()->for($product)->create();

            if ($branch !== null) {
                BranchStock::factory()->for($variant, 'variant')->for($branch)->create(['quantity' => $quantity, 'reserved' => $reserved]);
            }
        });
    }

    public function withImage(): static
    {
        return $this->afterCreating(fn (Product $product) => $product
            ->addMedia(UploadedFile::fake()->image('product.jpg', 800, 800))
            ->toMediaCollection(Product::IMAGES));
    }
}
