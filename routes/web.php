<?php

declare(strict_types=1);

use App\Actions\I18n\SwitchLocale;
use Illuminate\Support\Facades\Route;

// The public portal chooser; each portal's routes live in routes/portals/{portal}.php.
Route::inertia('/', 'portal-chooser')->name('home');

Route::post('/locale', SwitchLocale::class)->name('locale.update');
