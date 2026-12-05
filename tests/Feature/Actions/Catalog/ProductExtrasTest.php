<?php

declare(strict_types=1);

use App\Actions\Catalog\ChangeProductPrices;
use App\Actions\Catalog\CreateProduct;
use App\Actions\Catalog\QuickEditProduct;
use App\Actions\Catalog\UpdateProduct;
use App\Enums\Identity\MerchantRole;
use App\Models\Category;
use App\Support\Catalog\MerchantProductPresenter;
use App\Support\Catalog\ProductFormInput;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\Catalog;

beforeEach(fn () => Storage::fake('local'));

it('stores the brand and the warranty in months from the product form (MW-2.2)', function (): void {
    $branch = Catalog::branch();
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    $category = Category::factory()->create();

    $product = CreateProduct::run($owner, $branch->merchant, ProductFormInput::details($branch->merchant, [
        'category' => $category->public_id, 'name' => 'سامسونج A55', 'price' => '3750.00', 'brand' => ' Samsung ', 'warranty_months' => '24',
    ]));

    expect([$product->brand, $product->warranty_months])->toBe(['Samsung', 24]);

    $kept = UpdateProduct::run($owner, $product, ProductFormInput::details($branch->merchant, ['name' => 'سامسونج A55 5G'], $product));
    expect([$kept->brand, $kept->warranty_months])->toBe(['Samsung', 24]);

    expect(fn () => UpdateProduct::run($owner, $product, ProductFormInput::details($branch->merchant, ['warranty_months' => 500], $product)))
        ->toThrow(ValidationException::class)
        ->and(fn () => UpdateProduct::run($owner, $product, ProductFormInput::details($branch->merchant, ['brand' => str_repeat('x', 81)], $product)))
        ->toThrow(ValidationException::class);
});

it('remembers the last price change with the previous price for the «تم تحديث السعر» badge (MW-2.0)', function (): void {
    $this->freezeSecond();
    $branch = Catalog::branch();
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    $product = Catalog::product($branch, 3, ['merchant_installment_amount' => 3_750_000, 'merchant_cash_amount' => 3_600_000]);

    expect(MerchantProductPresenter::priceChange($product->load('category')))->toBeNull();

    UpdateProduct::run($owner, $product, ProductFormInput::details($branch->merchant, ['description' => 'وصف جديد'], $product));
    expect($product->refresh()->price_changed_at)->toBeNull();

    ChangeProductPrices::run($owner, $branch->merchant, [$product->public_id], 10, false);
    $product->refresh()->load('category');

    expect($product->merchant_installment_amount)->toBe(4_125_000)
        ->and([$product->previous_installment_amount, $product->previous_cash_amount])->toBe([3_750_000, 3_600_000])
        ->and(MerchantProductPresenter::priceChange($product))->toBe(['at' => now()->toIso8601String(), 'previous_price' => 3_750_000])
        ->and(MerchantProductPresenter::row($product->load(['media', 'variants.stocks']), true, true)['price_change']['previous_price'])->toBe(3_750_000);
});

it('remembers a variant\'s previous price when the quick edit changes it', function (): void {
    $branch = Catalog::branch();
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    $product = Catalog::product($branch, 3, ['merchant_installment_amount' => 3_750_000]);
    $variant = Catalog::variant($product);

    QuickEditProduct::run($owner, $product->load('category'), null, [['variant' => $variant, 'price' => Lyd::of('3900'), 'quantity' => null]], false);

    expect($product->refresh()->price_changed_at)->not->toBeNull()
        ->and($product->previous_installment_amount)->toBe(3_750_000);
});
