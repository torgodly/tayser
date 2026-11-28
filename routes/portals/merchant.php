<?php

declare(strict_types=1);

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

    Route::middleware(['auth', 'portal:merchant', 'portal.idle'])->group(function (): void {
        Route::get('/', ShowDashboard::class)->name('dashboard');
    });
});
