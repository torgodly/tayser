<?php

declare(strict_types=1);

use App\Actions\Identity\KeepSessionAlive;
use App\Actions\Identity\ShowDashboard;
use App\Enums\Identity\Portal;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Merchant portal (/merchant, route names merchant.*)
|--------------------------------------------------------------------------
*/

$portal = Portal::Merchant;

Route::prefix('merchant')->name('merchant.')->middleware('portal.context:merchant')->group(function () use ($portal): void {
    require __DIR__.'/auth.php';

    Route::middleware(['auth', 'auth.session', 'portal:merchant', 'portal.idle'])->group(function (): void {
        Route::get('/', ShowDashboard::class)->name('dashboard');
        Route::post('session/keep-alive', KeepSessionAlive::class)->middleware('throttle:keep-alive')->name('session.keep-alive');
    });
});
