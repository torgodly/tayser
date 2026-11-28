<?php

declare(strict_types=1);

use App\Actions\Catalog\QuoteBundlePrice;
use App\Actions\Catalog\QuoteCustomerPrice;
use App\Data\Catalog\PlanOffer;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Plans\PlanDuration;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Catalog;

beforeEach(fn () => Storage::fake('local'));

/**
 * A variant of a product priced 3,750.00 / 3,600.00 (rules R2 example) at a 20% store.
 *
 * @param  array<string, mixed>  $merchant
 * @param  array<string, mixed>  $product
 */
function quotedVariant(array $merchant = [], array $product = [], ?Category $category = null): ProductVariant
{
    $branch = Catalog::branch(Merchant::factory()->create(['rate_bps' => 2000, ...$merchant]));

    return Catalog::variant(Catalog::product($branch, attributes: $product, category: $category));
}

it('prices the rules example: 3,750.00 → 4,500.00 = 12 × 375.00, and cash 3,600.00 → 3,960.00', function (): void {
    Catalog::cash(CashPurchaseMode::All);

    $quote = QuoteCustomerPrice::run(quotedVariant());

    expect($quote->installmentPrice?->dirham())->toBe(4_500_000)
        ->and($quote->cashPrice?->dirham())->toBe(3_960_000)
        ->and(array_map(fn (PlanOffer $plan): array => [$plan->months->value, $plan->monthly->dirham(), $plan->last->dirham()], $quote->plans))
        ->toBe([[3, 1_500_000, 1_500_000], [6, 750_000, 750_000], [12, 375_000, 375_000]])
        ->and($quote->featuredPlan()?->months)->toBe(PlanDuration::TwelveMonths);
});

it('lets the last installment absorb the rounding difference', function (): void {
    $quote = QuoteCustomerPrice::run(quotedVariant(product: ['merchant_installment_amount' => 1_000_000]));
    $three = $quote->plans[0];

    expect($quote->installmentPrice?->dirham())->toBe(1_200_000)
        ->and($three->monthly->dirham())->toBe(400_000)
        ->and($quote->plans[2]->monthly->dirham() * 11 + $quote->plans[2]->last->dirham())->toBe(1_200_000)
        ->and($quote->plans[2]->monthly->dirham())->toBe(100_000);

    $odd = QuoteCustomerPrice::run(quotedVariant(product: ['merchant_installment_amount' => 1_000_010]));
    $twelve = $odd->plans[2];

    expect($odd->installmentPrice?->dirham())->toBe(1_200_010)
        ->and($twelve->monthly->dirham())->toBe(100_000)
        ->and($twelve->last->dirham())->toBe(100_010);
});

it('omits the cash price while cash is off, and for a store not selected', function (): void {
    expect(QuoteCustomerPrice::run(quotedVariant())->cashPrice)->toBeNull()
        ->and(QuoteCustomerPrice::run(quotedVariant())->toArray())->not->toHaveKey('cash_price');

    Catalog::cash(CashPurchaseMode::SelectedMerchants);

    expect(QuoteCustomerPrice::run(quotedVariant())->cashPrice)->toBeNull()
        ->and(QuoteCustomerPrice::run(quotedVariant(['is_cash_enabled' => true]))->cashPrice?->dirham())->toBe(3_960_000);
});

it('omits the cash price in an installment-only category, and installments in a cash-only one', function (): void {
    Catalog::cash(CashPurchaseMode::All);

    $installmentOnly = QuoteCustomerPrice::run(quotedVariant(category: Category::factory()->installmentOnly()->create()));
    $cashOnly = QuoteCustomerPrice::run(quotedVariant(category: Category::factory()->cashOnly()->create()));

    expect($installmentOnly->cashPrice)->toBeNull()
        ->and($installmentOnly->installmentPrice?->dirham())->toBe(4_500_000)
        ->and($cashOnly->installmentPrice)->toBeNull()
        ->and($cashOnly->plans)->toBe([])
        ->and($cashOnly->cashPrice?->dirham())->toBe(3_960_000);
});

it('offers only plans the store offers, the product allows and the bounds admit', function (): void {
    $variant = quotedVariant(
        ['offered_plan_months' => [PlanDuration::SixMonths, PlanDuration::TwelveMonths], 'min_installment_amount' => 400_000, 'max_installment_amount' => 1_000_000],
        ['allowed_plan_months' => [PlanDuration::ThreeMonths, PlanDuration::SixMonths, PlanDuration::TwelveMonths]],
    );

    // 3 months: not offered by the store; 12 × 375.00 is below the 400.00 minimum; 6 × 750.00 fits.
    expect(array_map(fn (PlanOffer $plan): int => $plan->months->value, QuoteCustomerPrice::run($variant)->plans))->toBe([6]);
});

it('has no installment price when no plan survives the bounds or installment selling is suspended', function (): void {
    $bounded = QuoteCustomerPrice::run(quotedVariant(['max_installment_amount' => 100_000]));
    $suspended = QuoteCustomerPrice::run(quotedVariant(['installment_selling_suspended_at' => now()]));

    expect($bounded->installmentPrice)->toBeNull()->and($bounded->isPurchasable())->toBeFalse()
        ->and($suspended->installmentPrice)->toBeNull()->and($suspended->plans)->toBe([]);
});

it('uses a variant\'s own prices over the product\'s', function (): void {
    $variant = quotedVariant();
    $variant->update(['merchant_installment_amount' => 4_000_000]);

    expect(QuoteCustomerPrice::run($variant->fresh() ?? $variant)->installmentPrice?->dirham())->toBe(4_800_000);
});

it('applies the store rate, not a fixed one', function (): void {
    expect(QuoteCustomerPrice::run(quotedVariant(['rate_bps' => 1500]))->installmentPrice?->dirham())->toBe(4_312_500);
});

it('quotes a bundle from its own prices, months and its items\' categories', function (): void {
    Catalog::cash(CashPurchaseMode::All);
    $branch = Catalog::branch();
    $bundle = Bundle::factory()->for($branch->merchant)->create(['merchant_installment_amount' => 5_000_000, 'merchant_cash_amount' => 4_800_000]);
    $bundle->products()->attach([Catalog::product($branch)->id, Catalog::product($branch, category: Category::factory()->installmentOnly()->create())->id]);

    $quote = QuoteBundlePrice::run($bundle);

    expect($quote->installmentPrice?->dirham())->toBe(6_000_000)
        ->and(array_map(fn (PlanOffer $plan): int => $plan->months->value, $quote->plans))->toBe([6, 12])
        ->and($quote->cashPrice)->toBeNull();
});
