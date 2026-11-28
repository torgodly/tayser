<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Catalog\ProductImportFailure;
use App\Enums\Catalog\ProductImportStatus;
use App\Models\Branch;
use App\Models\ProductImport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImport>
 */
class ProductImportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => fn (array $attributes) => Branch::query()->whereKey($attributes['branch_id'])->value('merchant_id'),
            'branch_id' => Branch::factory(),
            'uploaded_by_id' => User::factory(),
            'status' => ProductImportStatus::Processing,
        ];
    }

    public function completed(int $created = 1, int $updated = 0): static
    {
        return $this->state([
            'status' => ProductImportStatus::Completed, 'total_rows' => $created + $updated, 'valid_rows' => $created + $updated,
            'created_count' => $created, 'updated_count' => $updated, 'finished_at' => now(),
        ]);
    }

    public function failed(ProductImportFailure $reason = ProductImportFailure::InvalidFile): static
    {
        return $this->state(['status' => ProductImportStatus::Failed, 'failure_reason' => $reason, 'finished_at' => now()]);
    }
}
