<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

it('does not register the kit preview outside the local environment', function (): void {
    expect(Route::has('dev.kit'))->toBeFalse();

    $this->get('/dev/kit')->assertNotFound();
});

it('serves the kit preview page in the local environment', function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    Route::middleware('web')->group(base_path('routes/web.php'));
    Route::getRoutes()->refreshNameLookups();

    $this->get('/dev/kit')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('dev/kit'));
});
