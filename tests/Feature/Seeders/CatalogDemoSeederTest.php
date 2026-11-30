<?php

declare(strict_types=1);

use App\Actions\Catalog\QuoteCustomerPrice;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImport;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => config(['app.demo_password' => 'demo-password-2026']));

it('seeds the Figma catalog example idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $a55 = Product::query()->where('sku', 'SM-A556')->sole();
    $quote = QuoteCustomerPrice::run($a55->variants()->firstOrFail());

    // 19 for الريادة (the MW-2 list states, the MW-3 orders examples and the merchant home's watch and laptop: published, drafts with and without images,
    // hidden, archived), 2 drafts from its demo import and دار الأناقة's watch, sold in BillingDemoSeeder's September.
    expect(Product::query()->count())->toBe(22)
        ->and(Product::query()->where('name', '!=', 'مكيف شارب 12000 وحدة')->whereNotIn('sku', ['ANK-Q20', 'SM-25W'])->whereDoesntHave('media')->count())->toBe(0)
        ->and(ProductImport::query()->count())->toBe(1)
        ->and(Category::query()->where('installments_allowed', false)->count())->toBe(1)
        ->and(Bundle::query()->active()->count())->toBe(1)
        ->and($a55->merchant_installment_amount)->toBe(3_750_000)
        ->and($a55->merchant_cash_amount)->toBe(3_600_000)
        ->and($quote->installmentPrice?->dirham())->toBe(4_500_000)
        ->and($quote->featuredPlan()?->monthly->dirham())->toBe(375_000);
});
