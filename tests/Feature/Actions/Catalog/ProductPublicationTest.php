<?php

declare(strict_types=1);

use App\Actions\Catalog\AddProductImage;
use App\Actions\Catalog\ArchiveProduct;
use App\Actions\Catalog\PublishProduct;
use App\Actions\Catalog\RemoveProductImage;
use App\Actions\Catalog\ReviewProductPublication;
use App\Actions\Catalog\ShowProductImage;
use App\Data\Catalog\PublicationReview;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\Published;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\Catalog;

beforeEach(fn () => Storage::fake('local'));

describe('ReviewProductPublication', function (): void {
    it('previews the conditions and the customer price before publishing, without Tayser approval', function (): void {
        $owner = staffMember(MerchantRole::Owner, Merchant::factory()->create(['rate_bps' => 2000]));
        $product = Product::factory()->withVariant()->withImage()->for($owner->organization)->create();

        $review = ReviewProductPublication::run($owner, $product);

        expect($review->isReady())->toBeTrue()
            ->and($review->quote->installmentPrice?->dirham())->toBe(4_500_000)
            ->and($review->quote->featuredPlan()?->monthly->dirham())->toBe(375_000);
    });

    it('lists what is missing: an image, the price the category needs, a plan, open cash', function (): void {
        $owner = staffMember(MerchantRole::Owner, Merchant::factory()->create(['max_installment_amount' => 10_000]));
        $product = Product::factory()->withVariant()->for($owner->organization)->create();

        expect(ReviewProductPublication::run($owner, $product)->unmetConditions())
            ->toBe([PublicationReview::HAS_IMAGE, PublicationReview::HAS_PLAN]);

        $cashOnly = Product::factory()->withVariant()->withImage()->for($owner->organization)
            ->for(Category::factory()->cashOnly()->create())->priced(3_750_000, null)->create();

        expect(ReviewProductPublication::run($owner, $cashOnly)->unmetConditions())
            ->toBe([PublicationReview::HAS_PRICE, PublicationReview::CASH_AVAILABLE]);
    });

    it('accepts a cash-only product once cash is open for the store', function (): void {
        Catalog::cash(CashPurchaseMode::All);
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->withVariant()->withImage()->for($owner->organization)->for(Category::factory()->cashOnly()->create())->create();

        expect(ReviewProductPublication::run($owner, $product)->isReady())->toBeTrue();
    });
});

describe('PublishProduct and ArchiveProduct', function (): void {
    it('publishes a ready draft, archives it, and restores it', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->withVariant()->withImage()->for($owner->organization)->create();

        PublishProduct::run($owner, $product);
        expect($product->fresh()?->status)->toBeInstanceOf(Published::class)->and($product->fresh()?->published_at)->not->toBeNull();

        ArchiveProduct::run($owner, $product);
        expect($product->fresh()?->status)->toBeInstanceOf(Archived::class)->and($product->fresh()?->archived_at)->not->toBeNull();

        PublishProduct::run($owner, $product->fresh() ?? $product);
        expect($product->fresh()?->status)->toBeInstanceOf(Published::class)->and($product->fresh()?->archived_at)->toBeNull();
    });

    it('refuses to publish a product missing a condition', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->withVariant()->for($owner->organization)->create();

        expect(fn () => PublishProduct::run($owner, $product))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::NotPublishable)
                ->and($refusal->details['conditions'])->toBe([PublicationReview::HAS_IMAGE]));
    });

    it('refuses illegal transitions: publishing a published product, archiving an archived one', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $published = Product::factory()->published()->withVariant()->withImage()->for($owner->organization)->create();
        $archived = Product::factory()->archived()->withVariant()->for($owner->organization)->create();

        expect(fn () => PublishProduct::run($owner, $published))->toThrow(fn (CatalogRefusal $r) => expect($r->reason)->toBe(CatalogRefusalReason::TransitionNotAllowed))
            ->and(fn () => ArchiveProduct::run($owner, $archived))->toThrow(fn (CatalogRefusal $r) => expect($r->reason)->toBe(CatalogRefusalReason::TransitionNotAllowed))
            ->and($published->status->canTransitionTo(Draft::class))->toBeFalse();
    });

    it('keeps sellers and other stores out', function (): void {
        $product = Product::factory()->withVariant()->withImage()->create();

        expect(fn () => PublishProduct::run(staffMember(MerchantRole::Seller, $product->merchant), $product))->toThrow(AuthorizationException::class)
            ->and(fn () => ArchiveProduct::run(staffMember(MerchantRole::Owner), $product))->toThrow(AuthorizationException::class);
    });
});

describe('product images', function (): void {
    it('stores a valid image on the private disk and removes it', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->for($owner->organization)->create();

        $media = AddProductImage::run($owner, $product, UploadedFile::fake()->image('a55.jpg', 800, 800));

        expect($media->disk)->toBe('local')->and($product->getMedia(Product::IMAGES))->toHaveCount(1);
        Storage::disk('local')->assertExists($media->getPathRelativeToRoot());

        RemoveProductImage::run($owner, $product, (string) $media->uuid);
        expect($product->fresh()?->getMedia(Product::IMAGES))->toHaveCount(0);
    });

    it('refuses files that are not images or are too large', function (string $name, int $kilobytes): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->for($owner->organization)->create();

        expect(fn () => AddProductImage::run($owner, $product, UploadedFile::fake()->create($name, $kilobytes)))->toThrow(ValidationException::class);
    })->with([['virus.exe', 10], ['notes.pdf', 10], ['huge.jpg', 6000]]);

    it('serves images of a visible product to anyone, others only to the store and Tayser moderation', function (): void {
        $visible = Catalog::product(Catalog::branch());
        $draft = Product::factory()->withImage()->create();
        $uuid = fn (Product $product): string => (string) $product->getFirstMedia(Product::IMAGES)?->uuid;

        expect(ShowProductImage::run(null, $visible, $uuid($visible))->uuid)->toBe($uuid($visible))
            ->and(ShowProductImage::run(staffMember(MerchantRole::Seller, $draft->merchant), $draft, $uuid($draft))->uuid)->toBe($uuid($draft))
            ->and(ShowProductImage::run(staffMember(TayserRole::Content), $draft, $uuid($draft))->uuid)->toBe($uuid($draft))
            ->and(fn () => ShowProductImage::run(null, $draft, $uuid($draft)))->toThrow(AuthorizationException::class)
            ->and(fn () => ShowProductImage::run(staffMember(MerchantRole::Owner), $draft, $uuid($draft)))->toThrow(AuthorizationException::class)
            ->and(fn () => ShowProductImage::run(staffMember(TayserRole::Finance), $draft, $uuid($draft)))->toThrow(AuthorizationException::class);
    });
});
