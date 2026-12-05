<?php

declare(strict_types=1);

use App\Actions\I18n\SwitchLocale;
use Illuminate\Support\Facades\Route;

// The public portal chooser; each portal's routes live in routes/portals/{portal}.php.
Route::inertia('/', 'portal-chooser')->name('home');

Route::post('/locale', SwitchLocale::class)->name('locale.update');

// Public legal pages linked from the store application's consents (MW-0.4 8.2). The text is a placeholder until the
// owner supplies the reviewed terms and privacy policy (lang/frontend/*/legal.json).
Route::inertia('/terms', 'legal/terms')->name('legal.terms');
Route::inertia('/privacy', 'legal/privacy')->name('legal.privacy');

// An unknown address runs through the web middleware (session, sign-in, locale), so its 404 is the app's error page in
// the visitor's portal shell rather than a session-less bare page (RenderErrorPage).
Route::fallback(fn () => abort(404))->name('fallback');

// The UI kit preview (docs/design-system.md): a local-only dev page, never registered outside `local` (ADR 0001).
if (app()->isLocal()) {
    Route::inertia('/dev/kit', 'dev/kit')->name('dev.kit');
}
