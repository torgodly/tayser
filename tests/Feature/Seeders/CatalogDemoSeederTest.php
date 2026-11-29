<?php

declare(strict_types=1);

use App\Actions\Catalog\QuoteCustomerPrice;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => config(['app.demo_password' => 'demo-password-2026']));

it('seeds the Figma catalog example idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $a55 = Product::query()->where('sku', 'SM-A556')->sole();
    $quote = QuoteCustomerPrice::run($a55->variants()->firstOrFail());

    expect(Product::query()->count())->toBe(14) // with دار الأناقة's watch (BillingDemoSeeder's September) and the MW-3 orders examples
        ->and(Category::query()->where('installments_allowed', false)->count())->toBe(1)
        ->and(Bundle::query()->active()->count())->toBe(1)
        ->and($a55->merchant_installment_amount)->toBe(3_750_000)
        ->and($a55->merchant_cash_amount)->toBe(3_600_000)
        ->and($quote->installmentPrice?->dirham())->toBe(4_500_000)
        ->and($quote->featuredPlan()?->monthly->dirham())->toBe(375_000);
});
