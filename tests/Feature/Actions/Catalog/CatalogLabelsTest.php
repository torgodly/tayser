<?php

declare(strict_types=1);

use App\Enums\Catalog\BannerPlacement;
use App\Enums\Catalog\BannerStatus;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\ProductImportFailure;
use App\Enums\Catalog\ProductImportStatus;
use App\Enums\Catalog\ProductQuestionStatus;
use App\Enums\Catalog\ProductReportStatus;
use App\Enums\Catalog\ProductReportType;
use App\Enums\Catalog\StockLevel;
use App\Enums\Catalog\StockMovementType;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\Published;

it('labels every catalog status in Arabic and English', function (string $enum): void {
    foreach ($enum::cases() as $case) {
        foreach (['ar', 'en'] as $locale) {
            expect($case->label($locale))->not->toStartWith('enums.');
        }
    }
})->with([
    BannerPlacement::class, BannerStatus::class, BundleStatus::class, CatalogNotice::class, ProductImportFailure::class,
    ProductImportStatus::class, ProductQuestionStatus::class, ProductReportStatus::class, ProductReportType::class,
    StockLevel::class, StockMovementType::class,
]);

it('labels the product states and has a message for every refusal', function (): void {
    foreach ([Draft::class, Published::class, Archived::class] as $state) {
        expect((new $state(new Product))->label('ar'))->not->toStartWith('enums.');
    }

    foreach (CatalogRefusalReason::cases() as $reason) {
        app()->setLocale('ar');
        expect((new CatalogRefusal($reason))->userMessage())->not->toStartWith('catalog.');
        app()->setLocale('en');
        expect((new CatalogRefusal($reason))->userMessage())->not->toStartWith('catalog.');
    }
});

it('gives catalog moderation to content and operations, and categories and banners to content only', function (): void {
    expect(TayserRole::Content->permissions())->toContain(AdminPermission::CatalogModerate, AdminPermission::CatalogManage, AdminPermission::BannersManage)
        ->and(TayserRole::Operations->permissions())->toContain(AdminPermission::CatalogModerate)
        ->and(TayserRole::Operations->permissions())->not->toContain(AdminPermission::CatalogManage)
        ->and(TayserRole::Finance->permissions())->not->toContain(AdminPermission::CatalogModerate);
});
