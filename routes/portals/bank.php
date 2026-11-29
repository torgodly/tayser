<?php

declare(strict_types=1);

use App\Actions\Identity\KeepSessionAlive;
use App\Actions\Identity\ShowDashboard;
use App\Enums\Identity\Portal;
use App\Support\Navigation\PlaceholderRoutes;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Bank portal (/bank, route names bank.*)
|--------------------------------------------------------------------------
*/

$portal = Portal::Bank;

Route::prefix('bank')->name('bank.')->middleware('portal.context:bank')->group(function () use ($portal): void {
    require __DIR__.'/auth.php';

    Route::middleware(['auth', 'auth.session', 'portal:bank', 'portal.idle'])->group(function () use ($portal): void {
        Route::get('/', ShowDashboard::class)->name('dashboard');
        Route::post('session/keep-alive', KeepSessionAlive::class)->middleware('throttle:keep-alive')->name('session.keep-alive');

        // Nav pages not built yet: the registry in App\Support\Navigation\BankNavigation.
        PlaceholderRoutes::register($portal);
    });
});
