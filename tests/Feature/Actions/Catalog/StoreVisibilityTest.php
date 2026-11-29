<?php

declare(strict_types=1);

use App\Actions\Catalog\ChangeProductsVisibility;
use App\Actions\Catalog\CreateBundle;
use App\Actions\Catalog\HideProduct;
use App\Actions\Catalog\ListCustomerProducts;
use App\Actions\Orders\AcceptOrder;
use App\Data\Catalog\BundleDetails;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\AuditEntry;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Published;
use App\Support\Catalog\MerchantProductPresenter;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Catalog;
use Tests\Support\Orders;

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
});

it('hides a published product from customers without archiving it, audited, and shows it again («إخفاء» / «إظهار», MW-2.0)', function (): void {
    $branch = Catalog::branch();
    $product = Catalog::product($branch);
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);

    expect(ChangeProductsVisibility::run($owner, $branch->merchant, [$product->public_id], true))->toBe(1);

    $product->refresh();
    expect($product->status)->toBeInstanceOf(Published::class)
        ->and($product->isHiddenByMerchant())->toBeTrue()
        ->and($product->isSellable())->toBeFalse()
        ->and(ListCustomerProducts::run()->total())->toBe(0)
        ->and(Product::query()->visibleToCustomers(CashPurchaseMode::All)->count())->toBe(0)
        ->and(MerchantProductPresenter::visibility($product->load('variants.stocks'), true, MerchantProductPresenter::stocks($product)))->toBe('store_hidden')
        ->and(AuditEntry::query()->where('event', AuditEvent::ProductStoreHidden)->whereMorphedTo('subject', $product)->exists())->toBeTrue();

    expect(ChangeProductsVisibility::run($owner, $branch->merchant, [$product->public_id], true))->toBe(0)
        ->and(ChangeProductsVisibility::run($owner, $branch->merchant, [$product->public_id], false))->toBe(1)
        ->and($product->refresh()->isHiddenByMerchant())->toBeFalse()
        ->and(ListCustomerProducts::run()->total())->toBe(1)
        ->and(AuditEntry::query()->where('event', AuditEvent::ProductStoreShown)->exists())->toBeTrue();
});

it('keeps Tayser\'s moderation hide separate: «إظهار» by the store does not lift it', function (): void {
    $branch = Catalog::branch();
    $product = Catalog::product($branch);
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    HideProduct::run(staffMember(TayserRole::Content), $product, 'سعر مضلل');

    ChangeProductsVisibility::run($owner, $branch->merchant, [$product->public_id], true);
    ChangeProductsVisibility::run($owner, $branch->merchant, [$product->public_id], false);

    expect($product->refresh()->isHiddenByTayser())->toBeTrue()
        ->and($product->isHiddenByMerchant())->toBeFalse()
        ->and(ListCustomerProducts::run()->total())->toBe(0);
});

it('refuses checkout of a hidden product and holds an order placed before the hide (MW-3.4)', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    $order = Orders::place(Orders::customer(), $branch, $phone);

    ChangeProductsVisibility::run($owner, $branch->merchant, [$phone->product->public_id], true);

    expect(fn () => Orders::checkout(Orders::customer(), Orders::cart([[$phone, $branch]])))->toThrow(OrderRefusal::class, 'product_unavailable')
        ->and(fn () => AcceptOrder::run($owner, $order))->toThrow(OrderRefusal::class, 'order_on_hold')
        ->and($order->refresh()->hold_reason)->toBe(OrderHoldReason::NotOnSale);
});

it('stops an active bundle holding the hidden product and resumes it when shown again', function (): void {
    $branch = Catalog::branch();
    $products = [Catalog::product($branch), Catalog::product($branch)];
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    $bundle = CreateBundle::run($owner, $branch->merchant, new BundleDetails('باقة', $products, Lyd::of('4200'), [PlanDuration::TwelveMonths]));

    ChangeProductsVisibility::run($owner, $branch->merchant, [$products[0]->public_id], true);
    expect($bundle->refresh()->status)->toBe(BundleStatus::AutoStopped);

    ChangeProductsVisibility::run($owner, $branch->merchant, [$products[0]->public_id], false);
    expect($bundle->refresh()->status)->toBe(BundleStatus::Active);
});

it('skips archived products and other stores\' products, and refuses a seller', function (): void {
    $branch = Catalog::branch();
    $archived = Product::factory()->archived()->for($branch->merchant)->create();
    $foreign = Catalog::product(Catalog::branch());

    expect(ChangeProductsVisibility::run(staffMember(MerchantRole::Owner, $branch->merchant), $branch->merchant, [$archived->public_id, $foreign->public_id], true))->toBe(0)
        ->and($foreign->refresh()->isHiddenByMerchant())->toBeFalse();

    $product = Catalog::product($branch);
    expect(fn () => ChangeProductsVisibility::run(staffMember(MerchantRole::Seller, $branch->merchant, $branch), $branch->merchant, [$product->public_id], true))
        ->toThrow(AuthorizationException::class);
});

it('serves the bulk hide on merchant.products.visibility.update', function (): void {
    $branch = Catalog::branch();
    $product = Catalog::product($branch);

    $this->actingAs(staffMember(MerchantRole::Owner, $branch->merchant))
        ->put(route('merchant.products.visibility.update'), ['products' => [$product->public_id], 'hidden' => true])
        ->assertRedirect()
        ->assertSessionHas('status', 'products_hidden');

    expect($product->refresh()->isHiddenByMerchant())->toBeTrue();
});
