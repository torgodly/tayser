<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Auth\AttemptStaffSignIn;
use App\Http\Auth\RequireKnownDevice;
use App\Http\Auth\Responses\SignedInResponse;
use App\Http\Auth\Responses\SignedOutResponse;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Fortify;

/**
 * Fortify is the sign-in engine; Tayser owns the routes (one set per portal) and the steps:
 * portal-aware credentials with lockout, then the new-device SMS code (ADR 0005).
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->singleton(LoginResponse::class, SignedInResponse::class);
        $this->app->singleton(LogoutResponse::class, SignedOutResponse::class);
    }

    public function boot(): void
    {
        Fortify::authenticateThrough(fn (): array => [
            AttemptStaffSignIn::class,
            RequireKnownDevice::class,
        ]);
    }
}
