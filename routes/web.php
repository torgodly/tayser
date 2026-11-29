<?php

declare(strict_types=1);

use App\Actions\I18n\SwitchLocale;
use Illuminate\Support\Facades\Route;

// The public portal chooser; each portal's routes live in routes/portals/{portal}.php.
Route::inertia('/', 'portal-chooser')->name('home');

Route::post('/locale', SwitchLocale::class)->name('locale.update');

// The UI kit preview (docs/design-system.md): a local-only dev page, never registered outside `local` (ADR 0001).
if (app()->isLocal()) {
    Route::inertia('/dev/kit', 'dev/kit')->name('dev.kit');
}
