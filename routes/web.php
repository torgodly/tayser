<?php

declare(strict_types=1);

use App\Actions\I18n\SwitchLocale;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::post('/locale', SwitchLocale::class)->name('locale.update');
