<?php

declare(strict_types=1);

use App\Actions\Governance\CancelApproval;
use App\Actions\Governance\DecideApproval;
use App\Actions\Governance\EmergencyStopCash;
use App\Actions\Governance\ProposeCashSwitchChange;
use App\Actions\Governance\ProposeDunningDurations;
use App\Actions\Governance\UpdateOperationsSettings;
use App\Actions\Identity\KeepSessionAlive;
use App\Actions\Identity\ShowDashboard;
use App\Enums\Identity\Portal;
use App\Support\Navigation\PlaceholderRoutes;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tayser admin portal (/admin, route names admin.*)
|--------------------------------------------------------------------------
*/

$portal = Portal::Admin;

Route::prefix('admin')->name('admin.')->middleware('portal.context:admin')->group(function () use ($portal): void {
    require __DIR__.'/auth.php';

    Route::middleware(['auth', 'auth.session', 'portal:admin', 'portal.idle'])->group(function () use ($portal): void {
        Route::get('/', ShowDashboard::class)->name('dashboard');
        Route::post('session/keep-alive', KeepSessionAlive::class)->middleware('throttle:keep-alive')->name('session.keep-alive');

        // Nav pages not built yet: the registry in App\Support\Navigation\AdminNavigation.
        PlaceholderRoutes::register($portal);

        Route::middleware('throttle:governance')->group(function (): void {
            Route::post('approvals/cash-switch', ProposeCashSwitchChange::class)->name('approvals.cash-switch.store');
            Route::post('approvals/dunning-durations', ProposeDunningDurations::class)->name('approvals.dunning-durations.store');
            Route::post('approvals/{approval}/decision', DecideApproval::class)->name('approvals.decision.store');
            Route::post('approvals/{approval}/cancellation', CancelApproval::class)->name('approvals.cancellation.store');
            Route::post('cash/emergency-stop', EmergencyStopCash::class)->name('cash.emergency-stop.store');
            Route::put('settings/operations', UpdateOperationsSettings::class)->name('settings.operations.update');
        });
    });
});
