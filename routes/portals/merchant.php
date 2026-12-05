<?php

declare(strict_types=1);

use App\Actions\Catalog\AddBundleImage;
use App\Actions\Catalog\AddProductImage;
use App\Actions\Catalog\ArchiveProduct;
use App\Actions\Catalog\ArchiveProducts;
use App\Actions\Catalog\ChangeProductPrices;
use App\Actions\Catalog\ChangeProductsVisibility;
use App\Actions\Catalog\CountProductImportRows;
use App\Actions\Catalog\DismissLastImportNotice;
use App\Actions\Catalog\DownloadProductImportErrors;
use App\Actions\Catalog\DownloadProductImportTemplate;
use App\Actions\Catalog\PreviewBundlePrice;
use App\Actions\Catalog\PreviewCustomerPrice;
use App\Actions\Catalog\PublishDraftProducts;
use App\Actions\Catalog\PublishProduct;
use App\Actions\Catalog\QuickEditProduct;
use App\Actions\Catalog\RemoveBundleImage;
use App\Actions\Catalog\RemoveProductImage;
use App\Actions\Catalog\RemoveProductVariant;
use App\Actions\Catalog\RestoreProduct;
use App\Actions\Catalog\SaveMerchantBundle;
use App\Actions\Catalog\SaveMerchantProduct;
use App\Actions\Catalog\SaveProductOptions;
use App\Actions\Catalog\ShowBundleImage;
use App\Actions\Catalog\ShowMerchantProducts;
use App\Actions\Catalog\ShowProductImage;
use App\Actions\Catalog\ShowProductImport;
use App\Actions\Catalog\StartProductImport;
use App\Actions\Catalog\StopBundle;
use App\Actions\Catalog\StoreMerchantBundle;
use App\Actions\Catalog\StoreMerchantProduct;
use App\Actions\Dashboard\DismissHomeTour;
use App\Actions\Dashboard\ShowMerchantDashboard;
use App\Actions\Fulfilment\AddDriver;
use App\Actions\Fulfilment\AssignDriver;
use App\Actions\Fulfilment\ConfirmCashHandover;
use App\Actions\Fulfilment\ExportDeliveryBoard;
use App\Actions\Fulfilment\ExportDrivers;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\HandOverOrderFromDriver;
use App\Actions\Fulfilment\PreviewHandover;
use App\Actions\Fulfilment\ReactivateDriver;
use App\Actions\Fulfilment\ReportDeliveryFailed;
use App\Actions\Fulfilment\RescheduleDelivery;
use App\Actions\Fulfilment\ResendDriverText;
use App\Actions\Fulfilment\ReturnDeliveryToBranch;
use App\Actions\Fulfilment\SendOrderWithDriver;
use App\Actions\Fulfilment\SettleDriverCashDifference;
use App\Actions\Fulfilment\ShowMerchantDelivery;
use App\Actions\Fulfilment\ShowMerchantDrivers;
use App\Actions\Fulfilment\SuspendDriver;
use App\Actions\Fulfilment\TransferOrderForHandover;
use App\Actions\Fulfilment\UpdateDriver;
use App\Actions\Identity\KeepSessionAlive;
use App\Actions\Notifications\MarkNotificationsRead;
use App\Actions\Notifications\OpenNotification;
use App\Actions\Notifications\ShowNotificationFeed;
use App\Actions\Notifications\ShowNotifications;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\AcceptSelectedOrders;
use App\Actions\Orders\ExportMerchantOrders;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Orders\PartiallyAcceptOrder;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\ResumeHeldOrder;
use App\Actions\Orders\ShowMerchantOrders;
use App\Actions\Orders\StartPreparingOrder;
use App\Actions\Orders\TransferOrderToBranch;
use App\Actions\Plans\ExportMerchantInstallments;
use App\Actions\Plans\ShowMerchantInstallments;
use App\Actions\Replacements\AcceptReplacementForInspection;
use App\Actions\Replacements\AddDisputeEvidence;
use App\Actions\Replacements\ConfirmReplacement;
use App\Actions\Replacements\ExportMerchantReplacements;
use App\Actions\Replacements\HandOverReplacement;
use App\Actions\Replacements\MarkNoReplacement;
use App\Actions\Replacements\MarkReplacementReceived;
use App\Actions\Replacements\RejectReplacement;
use App\Actions\Replacements\ShowMerchantReplacements;
use App\Actions\Replacements\ShowReplacementPhoto;
use App\Actions\Sales\CancelSaleSession;
use App\Actions\Sales\IssueSaleSessionLinkCode;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\RequestSaleLimitIncrease;
use App\Actions\Sales\ResendSaleSession;
use App\Actions\Sales\ShowInStoreSales;
use App\Actions\Sales\StartSaleSession;
use App\Actions\Sales\UpdateSaleSessionCart;
use App\Actions\Transfers\DownloadTransferStatement;
use App\Actions\Transfers\ExportMerchantTransfers;
use App\Actions\Transfers\ShowMerchantBankTransfers;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\Portal;
use App\Support\Navigation\PlaceholderRoutes;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Merchant portal (/merchant, route names merchant.*)
|--------------------------------------------------------------------------
*/

$portal = Portal::Merchant;

Route::prefix('merchant')->name('merchant.')->middleware('portal.context:merchant')->group(function () use ($portal): void {
    require __DIR__.'/auth.php';
    require __DIR__.'/onboarding.php';

    Route::middleware(['auth', 'auth.session', 'portal:merchant', 'portal.idle'])->group(function () use ($portal): void {
        Route::get('/', ShowMerchantDashboard::class)->name('dashboard');
        Route::post('home-tour', DismissHomeTour::class)->name('home-tour.dismiss');
        Route::post('session/keep-alive', KeepSessionAlive::class)->middleware('throttle:keep-alive')->name('session.keep-alive');

        // MW-1.3 notifications: the page, the bell's feed, opening one, and marking all read.
        Route::get('notifications', ShowNotifications::class)->name('notifications.index');
        Route::get('notifications/feed', ShowNotificationFeed::class)->name('notifications.feed');
        Route::post('notifications/read', MarkNotificationsRead::class)->name('notifications.read');
        Route::get('notifications/{notification}/open', OpenNotification::class)->whereUuid('notification')->name('notifications.open');

        // MW-1.2 in-store sale: the page, then the sale's cart, link and outcome steps.
        Route::middleware('can:'.MerchantPermission::SalesCreate->value)->group(function (): void {
            Route::get('sales/new', ShowInStoreSales::class)->name('sales.new');
            Route::post('sales', StartSaleSession::class)->name('sales.store');
            Route::put('sales/{saleSession}/cart', UpdateSaleSessionCart::class)->name('sales.cart.update');
            Route::post('sales/{saleSession}/link-code', IssueSaleSessionLinkCode::class)->name('sales.link-code.store');
            Route::post('sales/{saleSession}/link', LinkSaleSessionCustomer::class)->name('sales.link.store');
            Route::post('sales/{saleSession}/cancellation', CancelSaleSession::class)->name('sales.cancellation.store');
            Route::post('sales/{saleSession}/resend', ResendSaleSession::class)->name('sales.resend.store');
            Route::post('sales/{saleSession}/limit-increase', RequestSaleLimitIncrease::class)->name('sales.limit-increase.store');
        });

        // MW-1.4 the global «سلّم برمز الاستلام» window (JSON).
        Route::middleware('can:'.MerchantPermission::FulfilmentHandover->value)->group(function (): void {
            Route::post('handover/preview', PreviewHandover::class)->name('handover.preview');
            Route::post('handover', HandOverOrder::class)->name('handover.store');
            Route::post('handover/transfer', TransferOrderForHandover::class)->name('handover.transfer');
        });

        // MW-3 orders: the list with its side panel and export; each decision needs «orders.respond», which the
        // domain actions authorize per order (other store 404, wrong role 403).
        Route::middleware('can:'.MerchantPermission::OrdersView->value)->group(function (): void {
            Route::get('orders', ShowMerchantOrders::class)->name('orders');
            Route::get('orders/export', ExportMerchantOrders::class)->name('orders.export');
            Route::post('orders/acceptances', AcceptSelectedOrders::class)->name('orders.acceptances.store');
            Route::post('orders/{order}/acceptance', AcceptOrder::class)->name('orders.acceptance.store');
            Route::post('orders/{order}/partial-acceptance', PartiallyAcceptOrder::class)->name('orders.partial-acceptance.store');
            Route::post('orders/{order}/rejection', RejectOrder::class)->name('orders.rejection.store');
            Route::post('orders/{order}/preparation', StartPreparingOrder::class)->name('orders.preparation.store');
            Route::post('orders/{order}/ready', MarkOrderReady::class)->name('orders.ready.store');
            Route::post('orders/{order}/transfer', TransferOrderToBranch::class)->name('orders.transfer.store');
            Route::post('orders/{order}/resumption', ResumeHeldOrder::class)->name('orders.resumption.store');
        });

        // MW-4 delivery: the board with the order's panel and export; each step on an order or its cash, which the
        // domain actions authorize per order (another store 404, another branch 404).
        Route::middleware('can:'.MerchantPermission::FulfilmentHandover->value)->group(function (): void {
            Route::get('delivery', ShowMerchantDelivery::class)->name('delivery');
            Route::get('delivery/export', ExportDeliveryBoard::class)->name('delivery.export');
            Route::post('delivery/orders/{order}/driver', AssignDriver::class)->name('delivery.driver.store');
            Route::post('delivery/orders/{order}/handover', HandOverOrderFromDriver::class)->name('delivery.handover.store');
            Route::post('delivery/orders/{order}/return', ReturnDeliveryToBranch::class)->name('delivery.return.store');
            Route::post('delivery/attempts/{delivery}/dispatch', SendOrderWithDriver::class)->name('delivery.dispatch.store');
            Route::post('delivery/attempts/{delivery}/failure', ReportDeliveryFailed::class)->name('delivery.failure.store');
            Route::post('delivery/attempts/{delivery}/reschedule', RescheduleDelivery::class)->name('delivery.reschedule.store');
            Route::post('delivery/attempts/{delivery}/text', ResendDriverText::class)->name('delivery.text.store');
            Route::post('delivery/cash/{cashCollection}/receipt', ConfirmCashHandover::class)->name('delivery.cash.store');
        });

        // MW-4.4 drivers: the registry under «التسليم», its panel, export, and every change (owner, branch manager).
        Route::middleware('can:'.MerchantPermission::DriversManage->value)->group(function (): void {
            Route::get('delivery/drivers', ShowMerchantDrivers::class)->name('delivery.drivers');
            Route::get('delivery/drivers/export', ExportDrivers::class)->name('delivery.drivers.export');
            Route::post('delivery/drivers', AddDriver::class)->name('delivery.drivers.store');
            Route::put('delivery/drivers/{driver}', UpdateDriver::class)->name('delivery.drivers.update');
            Route::post('delivery/drivers/{driver}/suspension', SuspendDriver::class)->name('delivery.drivers.suspension.store');
            Route::post('delivery/drivers/{driver}/reactivation', ReactivateDriver::class)->name('delivery.drivers.reactivation.store');
            Route::post('delivery/cash/{cashCollection}/settlement', SettleDriverCashDifference::class)->name('delivery.cash.settlement.store');
        });

        // MW-5 replacements: the list with its side panel; each decision is authorized per request by the domain
        // actions (other store 404, another branch 404). Owners and branch managers only.
        Route::middleware('can:'.MerchantPermission::ReplacementsManage->value)->group(function (): void {
            Route::get('exchanges', ShowMerchantReplacements::class)->name('exchanges');
            Route::get('exchanges/export', ExportMerchantReplacements::class)->name('exchanges.export');
            Route::get('exchanges/{replacement}/photos/{media}', ShowReplacementPhoto::class)->whereUuid('media')->name('exchanges.photos.show');
            Route::post('exchanges/{replacement}/acceptance', AcceptReplacementForInspection::class)->name('exchanges.acceptance.store');
            Route::post('exchanges/{replacement}/arrival', MarkReplacementReceived::class)->name('exchanges.arrival.store');
            Route::post('exchanges/{replacement}/rejection', RejectReplacement::class)->name('exchanges.rejection.store');
            Route::post('exchanges/{replacement}/replacement', ConfirmReplacement::class)->name('exchanges.replacement.store');
            Route::post('exchanges/{replacement}/supplier-order', MarkNoReplacement::class)->name('exchanges.supplier-order.store');
            Route::post('exchanges/{replacement}/handover', HandOverReplacement::class)->name('exchanges.handover.store');
            Route::post('exchanges/{replacement}/evidence', AddDisputeEvidence::class)->name('exchanges.evidence.store');
        });

        // MW-2 products and bundles: the list with its panels; every change below needs «products.manage»,
        // except stock (per branch) which the domain actions authorize.
        Route::middleware('can:'.MerchantPermission::ProductsView->value)->group(function (): void {
            Route::get('products', ShowMerchantProducts::class)->name('products');
            Route::get('products/{product}/images/{media}', ShowProductImage::class)->whereUuid('media')->name('products.images.show');
            Route::get('bundles/{bundle}/images/{media}', ShowBundleImage::class)->whereUuid('media')->name('bundles.images.show');
        });

        Route::middleware('can:'.MerchantPermission::ProductsManage->value)->group(function (): void {
            Route::post('products', StoreMerchantProduct::class)->name('products.store');
            Route::post('products/quote', PreviewCustomerPrice::class)->name('products.quote');
            Route::post('products/prices', ChangeProductPrices::class)->name('products.prices.store');
            Route::post('products/archive', ArchiveProducts::class)->name('products.archive-many.store');
            Route::put('products/visibility', ChangeProductsVisibility::class)->name('products.visibility.update');
            Route::post('products/publish', PublishDraftProducts::class)->name('products.publish-many.store');
            Route::get('products/import/template', DownloadProductImportTemplate::class)->name('products.import-template');
            Route::post('products/imports', StartProductImport::class)->name('products.imports.store');
            Route::post('products/imports/count', CountProductImportRows::class)->name('products.imports.count');
            Route::get('products/imports/{import}', ShowProductImport::class)->name('products.imports.show');
            Route::get('products/imports/{import}/errors', DownloadProductImportErrors::class)->name('products.imports.errors');
            Route::post('products/imports/notice/dismiss', DismissLastImportNotice::class)->name('products.imports.notice.dismiss');
            Route::put('products/{product}', SaveMerchantProduct::class)->name('products.update');
            Route::put('products/{product}/quick', QuickEditProduct::class)->name('products.quick.update');
            Route::put('products/{product}/options', SaveProductOptions::class)->name('products.options.update');
            Route::delete('products/{product}/variants/{variant}', RemoveProductVariant::class)->name('products.variants.destroy');
            Route::post('products/{product}/publication', PublishProduct::class)->name('products.publication.store');
            Route::post('products/{product}/archive', ArchiveProduct::class)->name('products.archive.store');
            Route::post('products/{product}/restore', RestoreProduct::class)->name('products.restore.store');
            Route::post('products/{product}/images', AddProductImage::class)->name('products.images.store');
            Route::delete('products/{product}/images/{media}', RemoveProductImage::class)->whereUuid('media')->name('products.images.destroy');
            Route::post('bundles', StoreMerchantBundle::class)->name('bundles.store');
            Route::post('bundles/quote', PreviewBundlePrice::class)->name('bundles.quote');
            Route::put('bundles/{bundle}', SaveMerchantBundle::class)->name('bundles.update');
            Route::post('bundles/{bundle}/stop', StopBundle::class)->name('bundles.stop');
            Route::post('bundles/{bundle}/images', AddBundleImage::class)->name('bundles.images.store');
            Route::delete('bundles/{bundle}/images/{media}', RemoveBundleImage::class)->whereUuid('media')->name('bundles.images.destroy');
        });

        // MW-6 installments: the month's installments with the customer's plan panel, and the bank's transfers under
        // them with a transfer's panel and statement (the owner; no salary or limit ever).
        Route::middleware('can:'.MerchantPermission::InstallmentsView->value)->group(function (): void {
            Route::get('installments', ShowMerchantInstallments::class)->name('installments');
            Route::get('installments/export', ExportMerchantInstallments::class)->name('installments.export');
        });

        Route::middleware('can:'.MerchantPermission::FinanceView->value)->group(function (): void {
            Route::get('installments/transfers', ShowMerchantBankTransfers::class)->name('installments.transfers');
            Route::get('installments/transfers/export', ExportMerchantTransfers::class)->name('installments.transfers.export');
            Route::get('installments/transfers/{transfer}/statement', DownloadTransferStatement::class)->name('installments.transfers.statement');
        });

        // Nav pages not built yet: the registry in App\Support\Navigation\MerchantNavigation.
        PlaceholderRoutes::register($portal);
    });
});
