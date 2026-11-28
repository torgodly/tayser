<?php

declare(strict_types=1);

use App\Actions\Catalog\CreateBundle;
use App\Actions\Catalog\DismissProductReport;
use App\Actions\Catalog\HideProduct;
use App\Actions\Catalog\ListCustomerProducts;
use App\Actions\Catalog\ListOpenProductReports;
use App\Actions\Catalog\ReportProduct;
use App\Actions\Catalog\UnhideProduct;
use App\Data\Catalog\BundleDetails;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\ProductReportStatus;
use App\Enums\Catalog\ProductReportType;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\AuditEntry;
use App\Models\Product;
use App\Notifications\Catalog\CatalogNotification;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\Catalog;
use Tests\Support\FakeShopper;

beforeEach(fn () => Storage::fake('local'));

describe('HideProduct', function (): void {
    it('hides a reported product from customers, closes its reports, audits and notifies the store', function (TayserRole $role): void {
        Notification::fake();
        $branch = Catalog::branch();
        $product = Catalog::product($branch);
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);
        $report = ReportProduct::run(FakeShopper::named('سالم الورفلي'), $product, ProductReportType::Price, 'أعلى بـ 40%');

        HideProduct::run(staffMember($role), $product, 'سعر مضلل مقارنة بالسوق');

        expect($product->fresh()?->isHiddenByTayser())->toBeTrue()
            ->and($product->fresh()?->hidden_reason)->toBe('سعر مضلل مقارنة بالسوق')
            ->and($report->fresh()?->status)->toBe(ProductReportStatus::Hidden)
            ->and(ListCustomerProducts::run()->total())->toBe(0)
            ->and(AuditEntry::query()->where('event', AuditEvent::ProductHidden->value)->count())->toBe(1);
        Notification::assertSentTo($owner, CatalogNotification::class, fn (CatalogNotification $n): bool => $n->notice === CatalogNotice::ProductHidden
            && $n->subject['reason'] === 'سعر مضلل مقارنة بالسوق');
    })->with([TayserRole::Content, TayserRole::Operations, TayserRole::GeneralManager]);

    it('stops bundles containing the hidden product', function (): void {
        $branch = Catalog::branch();
        $products = [Catalog::product($branch), Catalog::product($branch)];
        $bundle = CreateBundle::run(staffMember(MerchantRole::Owner, $branch->merchant), $branch->merchant, new BundleDetails('باقة', $products, Lyd::of('5000'), [PlanDuration::TwelveMonths]));

        HideProduct::run(staffMember(TayserRole::Content), $products[0], 'منتج ممنوع');

        expect($bundle->fresh()?->status)->toBe(BundleStatus::AutoStopped);
    });

    it('refuses a second hide, a missing reason and anyone outside Tayser moderation', function (): void {
        $product = Catalog::product(Catalog::branch());
        $content = staffMember(TayserRole::Content);
        HideProduct::run($content, $product, 'سعر مضلل');

        expect(fn () => HideProduct::run($content, $product, 'مرة ثانية'))->toThrow(fn (CatalogRefusal $r) => expect($r->reason)->toBe(CatalogRefusalReason::AlreadyHidden))
            ->and(fn () => HideProduct::run($content, Catalog::product(Catalog::branch()), ''))->toThrow(ValidationException::class);

        foreach ([TayserRole::Finance, TayserRole::Support, TayserRole::RiskCompliance] as $role) {
            expect(fn () => HideProduct::run(staffMember($role), $product, 'سبب كافٍ'))->toThrow(AuthorizationException::class);
        }

        expect(fn () => HideProduct::run(staffMember(MerchantRole::Owner, $product->merchant), $product, 'سبب كافٍ'))->toThrow(AuthorizationException::class);
    });

    it('is lifted by Tayser after the store fixes the price, and the store is told', function (): void {
        Notification::fake();
        $product = Catalog::product(Catalog::branch());
        $owner = staffMember(MerchantRole::Owner, $product->merchant);
        $content = staffMember(TayserRole::Content);
        HideProduct::run($content, $product, 'سعر مضلل');

        UnhideProduct::run($content, $product, 'عدّل المحل السعر');

        expect($product->fresh()?->isHiddenByTayser())->toBeFalse()
            ->and(ListCustomerProducts::run()->total())->toBe(1)
            ->and(fn () => UnhideProduct::run($content, $product, 'مرة ثانية'))->toThrow(CatalogRefusal::class);
        Notification::assertSentTo($owner, CatalogNotification::class, fn (CatalogNotification $n): bool => $n->notice === CatalogNotice::ProductUnhidden);
    });
});

describe('product reports', function (): void {
    it('keeps one open report per customer and product, updating it', function (): void {
        $product = Catalog::product(Catalog::branch());
        $shopper = FakeShopper::named('نوال الرابطي');

        $first = ReportProduct::run($shopper, $product, ProductReportType::Price);
        $second = ReportProduct::run($shopper, $product, ProductReportType::Misleading, 'الوصف لا يطابق');

        expect($second->id)->toBe($first->id)->and($second->type)->toBe(ProductReportType::Misleading)
            ->and(ReportProduct::run(FakeShopper::named('سالم الورفلي'), $product, ProductReportType::Price)->id)->not->toBe($first->id);
    });

    it('cannot report a product customers cannot see', function (): void {
        $draft = Product::factory()->create();

        expect(fn () => ReportProduct::run(FakeShopper::named('سالم الورفلي'), $draft, ProductReportType::Other))
            ->toThrow(fn (CatalogRefusal $r) => expect($r->reason)->toBe(CatalogRefusalReason::ProductNotVisible));
    });

    it('queues open reports for Tayser moderation with counts in a fixed number of queries', function (): void {
        $product = Catalog::product(Catalog::branch());
        foreach (['أ ب', 'ج د', 'هـ و'] as $name) {
            ReportProduct::run(FakeShopper::named($name), $product, ProductReportType::Price);
        }
        $content = staffMember(TayserRole::Content);
        ListOpenProductReports::run($content);

        DB::enableQueryLog();
        $page = ListOpenProductReports::run($content);
        $page->getCollection()->each(fn ($report) => [$report->product->merchant->trade_name, $report->product->category->name_ar]);

        expect($page->total())->toBe(3)
            ->and($page->getCollection()->first()?->product->getAttribute('open_reports_count'))->toBe(3)
            ->and(count(DB::getQueryLog()))->toBeLessThanOrEqual(6)
            ->and(fn () => ListOpenProductReports::run(staffMember(MerchantRole::Owner)))->toThrow(AuthorizationException::class);
    });

    it('is dismissed with a reason, once', function (): void {
        $report = ReportProduct::run(FakeShopper::named('سالم الورفلي'), Catalog::product(Catalog::branch()), ProductReportType::Price);
        $content = staffMember(TayserRole::Content);

        DismissProductReport::run($content, $report, 'السعر مطابق للسوق');

        expect($report->fresh()?->status)->toBe(ProductReportStatus::Dismissed)
            ->and($report->fresh()?->resolved_by_id)->toBe($content->id)
            ->and(fn () => DismissProductReport::run($content, $report, 'مرة ثانية'))->toThrow(CatalogRefusal::class)
            ->and(fn () => DismissProductReport::run(staffMember(TayserRole::Finance), $report, 'سبب كافٍ'))->toThrow(AuthorizationException::class);
    });
});
