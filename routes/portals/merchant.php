<?php

declare(strict_types=1);

use App\Actions\Dashboard\ShowMerchantDashboard;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\PreviewHandover;
use App\Actions\Identity\KeepSessionAlive;
use App\Actions\Notifications\MarkNotificationsRead;
use App\Actions\Notifications\OpenNotification;
use App\Actions\Notifications\ShowNotificationFeed;
use App\Actions\Notifications\ShowNotifications;
use App\Actions\Sales\CancelSaleSession;
use App\Actions\Sales\IssueSaleSessionLinkCode;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\ResendSaleSession;
use App\Actions\Sales\ShowInStoreSales;
use App\Actions\Sales\StartSaleSession;
use App\Actions\Sales\UpdateSaleSessionCart;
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
        });

        // MW-1.4 the global «سلّم برمز الاستلام» window (JSON).
        Route::middleware('can:'.MerchantPermission::FulfilmentHandover->value)->group(function (): void {
            Route::post('handover/preview', PreviewHandover::class)->name('handover.preview');
            Route::post('handover', HandOverOrder::class)->name('handover.store');
        });

        // Nav pages not built yet: the registry in App\Support\Navigation\MerchantNavigation.
        PlaceholderRoutes::register($portal);
    });
});
