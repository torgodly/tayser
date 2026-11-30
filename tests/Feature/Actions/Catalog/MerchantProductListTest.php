<?php

declare(strict_types=1);

use App\Actions\Catalog\CountMerchantProducts;
use App\Actions\Catalog\ListMerchantProducts;
use App\Data\Catalog\ProductFilter;
use App\Enums\Catalog\StockLevel;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\BranchStock;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Catalog;

beforeEach(fn () => Storage::fake('local'));

it('counts and lists each KPI tab, leaving archived products out of "all"', function (): void {
    $branch = Catalog::branch();
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    Catalog::product($branch, 10, ['name' => 'سامسونج A55', 'sku' => 'SM-A556']);
    Catalog::product($branch, 2, ['name' => 'سماعات JBL']);
    Catalog::product($branch, 5, category: Category::factory()->cashOnly()->create());
    Product::factory()->for($branch->merchant)->create(['name' => 'مسودة']);
    Product::factory()->archived()->for($branch->merchant)->create();
    Catalog::product(Catalog::branch());

    expect(CountMerchantProducts::run($owner, $branch->merchant))->toBe([
        ProductFilter::ALL => 4, ProductFilter::DRAFTS => 1, ProductFilter::PUBLISHED => 3, ProductFilter::ARCHIVED => 1,
        ProductFilter::CASH_ONLY => 1, ProductFilter::RUNNING_LOW => 2, 'publishable_drafts' => 0, 'price_changed_today' => 0,
    ])->and(ListMerchantProducts::run($owner, $branch->merchant, new ProductFilter(ProductFilter::RUNNING_LOW))->pluck('name')->sort()->values()->all())
        ->toBe(['سماعات JBL', 'مسودة'])
        ->and(ListMerchantProducts::run($owner, $branch->merchant, new ProductFilter(search: 'SM-A5'))->pluck('name')->all())->toBe(['سامسونج A55'])
        ->and(ListMerchantProducts::run($owner, $branch->merchant, new ProductFilter(search: 'آيفون 15 برو'))->total())->toBe(0);
});

it('shows a branch manager the stock of their own branch only', function (): void {
    $branch = Catalog::branch();
    $other = Catalog::branch($branch->merchant);
    $product = Catalog::product($branch, 10);
    BranchStock::factory()->for(Catalog::variant($product), 'variant')->for($other)->create(['quantity' => 1]);

    $mine = ListMerchantProducts::run(staffMember(MerchantRole::BranchManager, branch: $other), $branch->merchant)->first();
    $all = ListMerchantProducts::run(staffMember(MerchantRole::Owner, $branch->merchant), $branch->merchant)->first();

    expect($mine?->variants->first()?->stocks->map->level()->all())->toBe([StockLevel::Low])
        ->and($all?->variants->first()?->stocks)->toHaveCount(2)
        ->and(CountMerchantProducts::run(staffMember(MerchantRole::BranchManager, branch: $other), $branch->merchant)[ProductFilter::RUNNING_LOW])->toBe(1)
        ->and(CountMerchantProducts::run(staffMember(MerchantRole::BranchManager, branch: $branch), $branch->merchant)[ProductFilter::RUNNING_LOW])->toBe(0);
});

it('is readable by every store role, never by another store or Tayser', function (): void {
    $branch = Catalog::branch();

    expect(ListMerchantProducts::run(staffMember(MerchantRole::Seller, branch: $branch), $branch->merchant)->total())->toBe(0)
        ->and(fn () => ListMerchantProducts::run(staffMember(MerchantRole::Owner), $branch->merchant))->toThrow(AuthorizationException::class)
        ->and(fn () => CountMerchantProducts::run(staffMember(TayserRole::Content), $branch->merchant))->toThrow(AuthorizationException::class);
});

it('lists products in a fixed number of queries', function (): void {
    $branch = Catalog::branch();
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    Catalog::product($branch);
    ListMerchantProducts::run($owner, $branch->merchant);

    DB::enableQueryLog();
    ListMerchantProducts::run($owner, $branch->merchant);
    $few = count(DB::getQueryLog());

    foreach (range(1, 4) as $ignored) {
        Catalog::product($branch);
    }

    DB::flushQueryLog();
    $page = ListMerchantProducts::run($owner, $branch->merchant);
    $page->each(fn (Product $product) => [$product->category->name_ar, $product->variants->flatMap->stocks->map->available(), $product->lastEditedBy?->name]);

    expect($page->total())->toBe(5)->and(count(DB::getQueryLog()))->toBe($few);
});
