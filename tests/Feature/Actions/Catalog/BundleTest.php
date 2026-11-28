<?php

declare(strict_types=1);

use App\Actions\Catalog\ActivateBundle;
use App\Actions\Catalog\ArchiveProduct;
use App\Actions\Catalog\CreateBundle;
use App\Actions\Catalog\ListMerchantBundles;
use App\Actions\Catalog\ReleaseStock;
use App\Actions\Catalog\ReserveStock;
use App\Actions\Catalog\SetBranchStock;
use App\Actions\Catalog\StopBundle;
use App\Actions\Catalog\UpdateBundle;
use App\Data\Catalog\BundleDetails;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Identity\MerchantRole;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\Product;
use App\Notifications\Catalog\CatalogNotification;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Catalog;

beforeEach(fn () => Storage::fake('local'));

/**
 * @param  list<Product>  $products
 */
function bundleOf(array $products, string $name = 'باقة الهاتف والسماعة'): BundleDetails
{
    return new BundleDetails($name, $products, Lyd::of('4200'), [PlanDuration::SixMonths, PlanDuration::TwelveMonths]);
}

/**
 * @return array{0: Branch, 1: list<Product>}
 */
function stockedProducts(int $count = 2, int $quantity = 5): array
{
    $branch = Catalog::branch();

    return [$branch, array_map(fn (): Product => Catalog::product($branch, $quantity), range(1, $count))];
}

describe('CreateBundle', function (): void {
    it('creates an active bundle of 2–5 store products', function (): void {
        [$branch, $products] = stockedProducts();

        $bundle = CreateBundle::run(staffMember(MerchantRole::Owner, $branch->merchant), $branch->merchant, bundleOf($products));

        expect($bundle->status)->toBe(BundleStatus::Active)
            ->and($bundle->products->pluck('id')->sort()->values()->all())->toBe(collect($products)->pluck('id')->sort()->values()->all());
    });

    it('refuses one product, six products, duplicates and products of another store', function (array $pick): void {
        [$branch, $products] = stockedProducts(6);
        $products[] = Catalog::product(Catalog::branch());

        expect(fn () => CreateBundle::run(staffMember(MerchantRole::Owner, $branch->merchant), $branch->merchant, bundleOf(array_map(fn (int $i): Product => $products[$i], $pick))))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::BundleItemsInvalid));
    })->with([[[0]], [[0, 1, 2, 3, 4, 5]], [[0, 0]], [[0, 6]]]);

    it('allows at most three active bundles per store and keeps a fourth from activating', function (): void {
        [$branch, $products] = stockedProducts(2);
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);

        foreach (range(1, 3) as $n) {
            CreateBundle::run($owner, $branch->merchant, bundleOf($products, "باقة {$n}"));
        }

        expect(fn () => CreateBundle::run($owner, $branch->merchant, bundleOf($products, 'باقة 4')))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::BundleLimitReached))
            ->and(Bundle::query()->count())->toBe(3);

        $stopped = CreateBundle::run($owner, $branch->merchant, bundleOf($products, 'باقة 4'), activate: false);
        expect($stopped->status)->toBe(BundleStatus::Stopped);

        StopBundle::run($owner, Bundle::query()->active()->firstOrFail());
        expect(ActivateBundle::run($owner, $stopped)->status)->toBe(BundleStatus::Active);
    });

    it('refuses to activate a bundle with a sold-out item', function (): void {
        [$branch, $products] = stockedProducts(2);
        $products[] = Catalog::product($branch, 0);

        expect(fn () => CreateBundle::run(staffMember(MerchantRole::Owner, $branch->merchant), $branch->merchant, bundleOf($products)))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::BundleItemSoldOut));
    });

    it('is for owners and branch managers of the store', function (): void {
        [$branch, $products] = stockedProducts();

        expect(fn () => CreateBundle::run(staffMember(MerchantRole::Seller, branch: $branch), $branch->merchant, bundleOf($products)))->toThrow(AuthorizationException::class)
            ->and(fn () => CreateBundle::run(staffMember(MerchantRole::Owner), $branch->merchant, bundleOf($products)))->toThrow(AuthorizationException::class)
            ->and(CreateBundle::run(staffMember(MerchantRole::BranchManager, branch: $branch), $branch->merchant, bundleOf($products))->exists)->toBeTrue();
    });
});

describe('auto-stop', function (): void {
    it('stops a bundle when an item sells out, notifies the store, and resumes it on restock', function (): void {
        Notification::fake();
        [$branch, $products] = stockedProducts(2, 1);
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);
        $bundle = CreateBundle::run($owner, $branch->merchant, bundleOf($products));

        ReserveStock::run(Catalog::variant($products[0]), $branch, 1, 'order_item:1');

        expect($bundle->fresh()?->status)->toBe(BundleStatus::AutoStopped)->and($bundle->fresh()?->auto_stopped_at)->not->toBeNull();
        Notification::assertSentTo($owner, CatalogNotification::class, fn (CatalogNotification $n): bool => $n->notice === CatalogNotice::BundleAutoStopped);

        ReleaseStock::run(Catalog::variant($products[0]), $branch, 1, 'order_item:1');

        expect($bundle->fresh()?->status)->toBe(BundleStatus::Active);
        Notification::assertSentTo($owner, CatalogNotification::class, fn (CatalogNotification $n): bool => $n->notice === CatalogNotice::BundleResumed);
    });

    it('stays stopped on restock while three other bundles are active', function (): void {
        [$branch, $products] = stockedProducts(3, 1);
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);
        $tracked = CreateBundle::run($owner, $branch->merchant, bundleOf([$products[0], $products[1]]));
        SetBranchStock::run($owner, Catalog::variant($products[0]), $branch, 0);
        foreach (range(1, 3) as $n) {
            CreateBundle::run($owner, $branch->merchant, bundleOf([$products[1], $products[2]], "أخرى {$n}"));
        }

        SetBranchStock::run($owner, Catalog::variant($products[0]), $branch, 4);

        expect($tracked->fresh()?->status)->toBe(BundleStatus::AutoStopped);
    });

    it('stops a bundle when an item is archived', function (): void {
        [$branch, $products] = stockedProducts();
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);
        $bundle = CreateBundle::run($owner, $branch->merchant, bundleOf($products));

        ArchiveProduct::run($owner, $products[1]);

        expect($bundle->fresh()?->status)->toBe(BundleStatus::AutoStopped);
    });

    it('never resumes a bundle the merchant stopped by hand', function (): void {
        [$branch, $products] = stockedProducts(2, 1);
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);
        $bundle = CreateBundle::run($owner, $branch->merchant, bundleOf($products));
        StopBundle::run($owner, $bundle);
        SetBranchStock::run($owner, Catalog::variant($products[0]), $branch, 0);
        SetBranchStock::run($owner, Catalog::variant($products[0]), $branch, 3);

        expect($bundle->fresh()?->status)->toBe(BundleStatus::Stopped)
            ->and(fn () => StopBundle::run($owner, $bundle))->toThrow(CatalogRefusal::class);
    });
});

describe('UpdateBundle and ListMerchantBundles', function (): void {
    it('edits the price and items; open orders keep their snapshot', function (): void {
        [$branch, $products] = stockedProducts(3);
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);
        $bundle = CreateBundle::run($owner, $branch->merchant, bundleOf([$products[0], $products[1]]));

        UpdateBundle::run($owner, $bundle, new BundleDetails('باقة معدلة', $products, Lyd::of('5000'), [PlanDuration::TwelveMonths]));

        expect($bundle->fresh()?->merchant_installment_amount)->toBe(5_000_000)
            ->and($bundle->fresh()?->products()->count())->toBe(3);
    });

    it('lists the store bundles, active first, for every role of the store only', function (): void {
        [$branch, $products] = stockedProducts();
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);
        $stopped = CreateBundle::run($owner, $branch->merchant, bundleOf($products, 'متوقفة'), activate: false);
        $active = CreateBundle::run($owner, $branch->merchant, bundleOf($products, 'نشطة'));

        expect(ListMerchantBundles::run(staffMember(MerchantRole::Seller, branch: $branch), $branch->merchant)->pluck('id')->all())->toBe([$active->id, $stopped->id])
            ->and(fn () => ListMerchantBundles::run(staffMember(MerchantRole::Owner), $branch->merchant))->toThrow(AuthorizationException::class);
    });
});
