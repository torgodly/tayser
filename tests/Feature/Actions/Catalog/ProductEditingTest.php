<?php

declare(strict_types=1);

use App\Actions\Catalog\CreateProduct;
use App\Actions\Catalog\SaveProductVariant;
use App\Actions\Catalog\UpdateProduct;
use App\Data\Catalog\VariantDetails;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\AuditEntry;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Draft;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Catalog;

describe('CreateProduct', function (): void {
    it('creates a draft with one plain variant and records who edited it', function (): void {
        $owner = staffMember(MerchantRole::Owner);

        $product = CreateProduct::run($owner, $owner->organization, Catalog::details(Category::factory()->create()));

        expect($product->status)->toBeInstanceOf(Draft::class)
            ->and($product->merchant_installment_amount)->toBe(3_750_000)
            ->and($product->merchant_cash_amount)->toBe(3_600_000)
            ->and($product->variants()->count())->toBe(1)
            ->and($product->last_edited_by_id)->toBe($owner->id)
            ->and($product->last_edited_at)->not->toBeNull()
            ->and(AuditEntry::query()->where('event', AuditEvent::ProductCreated->value)->count())->toBe(1);
    });

    it('creates the given variants in order', function (): void {
        $manager = staffMember(MerchantRole::BranchManager, branch: Catalog::branch());

        $product = CreateProduct::run($manager, $manager->organization, Catalog::details(Category::factory()->create()), [
            new VariantDetails(['السعة' => '256GB', 'اللون' => 'أسود'], 'A55-256-BLK'),
            new VariantDetails(['السعة' => '128GB', 'اللون' => 'أخضر'], 'A55-128-GRN', Lyd::of('3500')),
        ]);

        expect($product->variants->map->optionsLabel()->all())->toBe(['256GB · أسود', '128GB · أخضر'])
            ->and($product->variants[1]->merchantInstallmentPrice()?->dirham())->toBe(3_500_000);
    });

    it('refuses plan lengths the store does not offer', function (): void {
        $merchant = Merchant::factory()->create(['offered_plan_months' => [PlanDuration::SixMonths]]);
        $owner = staffMember(MerchantRole::Owner, $merchant);

        expect(fn () => CreateProduct::run($owner, $merchant, Catalog::details(Category::factory()->create(), months: [PlanDuration::TwelveMonths])))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::PlanMonthsNotOffered));
    });

    it('refuses a name already used in the same store, but not in another', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        Product::factory()->for($owner->organization)->create(['name' => 'سامسونج A55']);
        Product::factory()->create(['name' => 'سماعات JBL']);

        expect(fn () => CreateProduct::run($owner, $owner->organization, Catalog::details(Category::factory()->create())))->toThrow(ValidationException::class)
            ->and(CreateProduct::run($owner, $owner->organization, Catalog::details(Category::factory()->create(), 'سماعات JBL'))->exists)->toBeTrue();
    });

    it('lets owners and branch managers add products, never sellers, other stores or Tayser', function (): void {
        $merchant = Merchant::factory()->create();
        $details = Catalog::details(Category::factory()->create());

        foreach ([staffMember(MerchantRole::Seller, $merchant), staffMember(MerchantRole::Owner), staffMember(TayserRole::Content)] as $actor) {
            expect(fn () => CreateProduct::run($actor, $merchant, $details))->toThrow(Exception::class);
        }

        expect(Product::query()->count())->toBe(0);
    });
});

describe('UpdateProduct', function (): void {
    it('updates the prices for new orders and audits the before and after', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->published()->for($owner->organization)->create();

        UpdateProduct::run($owner, $product, Catalog::details($product->category, $product->name, '4000.00', '3800.00'));

        $entry = AuditEntry::query()->where('event', AuditEvent::ProductPricesChanged->value)->sole();
        expect($product->fresh()?->merchant_installment_amount)->toBe(4_000_000)
            ->and($entry->getAttribute('properties')['before']['merchant_installment_amount'])->toBe(3_750_000)
            ->and($entry->getAttribute('properties')['after']['merchant_installment_amount'])->toBe(4_000_000);
    });

    it('asks to confirm a price change above 30%, then accepts it', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->for($owner->organization)->create();
        $details = Catalog::details($product->category, $product->name, '5000.00', '3600.00');

        expect(fn () => UpdateProduct::run($owner, $product, $details))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::LargePriceChange))
            ->and($product->fresh()?->merchant_installment_amount)->toBe(3_750_000);

        UpdateProduct::run($owner, $product, $details, confirmLargePriceChange: true);

        expect($product->fresh()?->merchant_installment_amount)->toBe(5_000_000);
    });

    it('does not warn for a change of exactly 30%', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->for($owner->organization)->priced(1_000_000, 1_000_000)->create();

        UpdateProduct::run($owner, $product, Catalog::details($product->category, $product->name, '1300.00', '700.00'));

        expect($product->fresh()?->merchant_installment_amount)->toBe(1_300_000);
    });

    it('hides a product of another store and refuses sellers', function (): void {
        $product = Product::factory()->create();
        $details = Catalog::details($product->category, $product->name);

        expect(fn () => UpdateProduct::run(staffMember(MerchantRole::Owner), $product, $details))->toThrow(fn (AuthorizationException $e) => expect($e->status())->toBe(404))
            ->and(fn () => UpdateProduct::run(staffMember(MerchantRole::Seller, $product->merchant), $product, $details))->toThrow(AuthorizationException::class);
    });
});

describe('SaveProductVariant', function (): void {
    it('adds and edits variants with unique SKUs per product', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->withVariant()->for($owner->organization)->create();

        $variant = SaveProductVariant::run($owner, $product, new VariantDetails(['اللون' => 'أسود'], 'BLK'));
        SaveProductVariant::run($owner, $product, new VariantDetails(['اللون' => 'أزرق'], 'BLU', Lyd::of('3900')), $variant);

        expect($variant->fresh()?->options)->toBe(['اللون' => 'أزرق'])
            ->and($product->variants()->count())->toBe(2)
            ->and(fn () => SaveProductVariant::run($owner, $product, new VariantDetails(['اللون' => 'أحمر'], 'BLU')))->toThrow(ValidationException::class);
    });

    it('refuses a variant of another product', function (): void {
        $owner = staffMember(MerchantRole::Owner);
        $product = Product::factory()->for($owner->organization)->create();
        $foreign = Product::factory()->withVariant()->for($owner->organization)->create();

        expect(fn () => SaveProductVariant::run($owner, $product, new VariantDetails([]), Catalog::variant($foreign)))
            ->toThrow(NotFoundHttpException::class);
    });
});
