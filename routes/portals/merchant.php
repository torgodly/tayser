<?php

declare(strict_types=1);

use App\Actions\Identity\KeepSessionAlive;
use App\Actions\Identity\ShowDashboard;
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
        Route::get('/', ShowDashboard::class)->name('dashboard');
        Route::post('session/keep-alive', KeepSessionAlive::class)->middleware('throttle:keep-alive')->name('session.keep-alive');

        // Nav pages not built yet: the registry in App\Support\Navigation\MerchantNavigation.
        PlaceholderRoutes::register($portal);
    });
});
