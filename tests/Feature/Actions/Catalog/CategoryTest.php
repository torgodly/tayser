<?php

declare(strict_types=1);

use App\Actions\Catalog\ChangeCategorySaleMode;
use App\Actions\Catalog\CreateCategory;
use App\Actions\Catalog\UpdateCategory;
use App\Data\Catalog\CategoryDetails;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\AuditEntry;
use App\Models\Category;
use App\Models\Product;
use App\Notifications\Catalog\CatalogNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

describe('CreateCategory', function (): void {
    it('lets the content team add a category with both payment ways by default, audited', function (): void {
        $content = staffMember(TayserRole::Content);

        $category = CreateCategory::run($content, new CategoryDetails('مكيفات', 'Air conditioners'));

        expect($category->installments_allowed)->toBeTrue()
            ->and($category->cash_allowed)->toBeTrue()
            ->and($category->isCashOnly())->toBeFalse()
            ->and($category->last_changed_by_id)->toBe($content->id)
            ->and(AuditEntry::query()->where('event', AuditEvent::CategoryCreated->value)->count())->toBe(1);
    });

    it('refuses duplicate or empty names and a category with no way to pay', function (): void {
        $content = staffMember(TayserRole::Content);
        Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);

        expect(fn () => CreateCategory::run($content, new CategoryDetails('هواتف', 'Mobiles')))->toThrow(ValidationException::class)
            ->and(fn () => CreateCategory::run($content, new CategoryDetails('', 'X')))->toThrow(ValidationException::class)
            ->and(fn () => CreateCategory::run($content, new CategoryDetails('ساعات', 'Watches', false, false)))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::CategoryNeedsAPaymentWay));
    });

    it('is closed to other Tayser roles and to merchants', function (TayserRole|MerchantRole $role): void {
        expect(fn () => CreateCategory::run(staffMember($role), new CategoryDetails('أثاث', 'Furniture')))->toThrow(AuthorizationException::class);
    })->with([TayserRole::Operations, TayserRole::Finance, TayserRole::Support, MerchantRole::Owner]);
});

describe('UpdateCategory', function (): void {
    it('renames and deactivates a category', function (): void {
        $category = Category::factory()->create();

        UpdateCategory::run(staffMember(TayserRole::GeneralManager), $category, 'شاشات', 'Screens', false);

        expect($category->fresh()?->only(['name_ar', 'name_en', 'is_active']))->toBe(['name_ar' => 'شاشات', 'name_en' => 'Screens', 'is_active' => false]);
    });

    it('keeps its own name valid when unchanged', function (): void {
        $category = Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);

        expect(UpdateCategory::run(staffMember(TayserRole::Content), $category, 'هواتف', 'Phones', true)->name_ar)->toBe('هواتف');
    });
});

describe('ChangeCategorySaleMode', function (): void {
    it('makes a category cash-only at once, without a second approval, and notifies every store selling in it', function (): void {
        Notification::fake();
        $category = Category::factory()->create();
        $selling = staffMember(MerchantRole::Owner);
        $manager = staffMember(MerchantRole::BranchManager, $selling->organization);
        $seller = staffMember(MerchantRole::Seller, $selling->organization);
        $elsewhere = staffMember(MerchantRole::Owner);
        Product::factory()->for($selling->organization)->for($category)->create();

        ChangeCategorySaleMode::run(staffMember(TayserRole::Content), $category, false, true, 'منتجات غير مؤهلة للتقسيط');

        expect($category->fresh()?->isCashOnly())->toBeTrue()
            ->and(AuditEntry::query()->where('event', AuditEvent::CategorySaleModeChanged->value)->sole()->getAttribute('properties')['reason'])->toBe('منتجات غير مؤهلة للتقسيط');
        Notification::assertSentTo([$selling, $manager], CatalogNotification::class, fn (CatalogNotification $notice): bool => $notice->notice === CatalogNotice::CategorySaleModeChanged);
        Notification::assertNotSentTo([$seller, $elsewhere], CatalogNotification::class);
    });

    it('changes nothing and notifies nobody when the mode is unchanged', function (): void {
        Notification::fake();
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();

        ChangeCategorySaleMode::run(staffMember(TayserRole::Content), $category, true, true, 'بدون تغيير');

        Notification::assertNothingSent();
        expect(AuditEntry::query()->where('event', AuditEvent::CategorySaleModeChanged->value)->exists())->toBeFalse();
    });

    it('needs a reason and at least one way to pay', function (): void {
        $content = staffMember(TayserRole::Content);
        $category = Category::factory()->create();

        expect(fn () => ChangeCategorySaleMode::run($content, $category, false, true, ''))->toThrow(ValidationException::class)
            ->and(fn () => ChangeCategorySaleMode::run($content, $category, false, false, 'سبب كافٍ'))->toThrow(CatalogRefusal::class);
    });

    it('is closed to operations and to merchants', function (TayserRole|MerchantRole $role): void {
        expect(fn () => ChangeCategorySaleMode::run(staffMember($role), Category::factory()->create(), false, true, 'سبب كافٍ'))
            ->toThrow(AuthorizationException::class);
    })->with([TayserRole::Operations, MerchantRole::Owner]);
});
