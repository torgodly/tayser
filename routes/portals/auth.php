<?php

declare(strict_types=1);

use App\Actions\Identity\AcceptInvitation;
use App\Actions\Identity\ShowInvitation;
use App\Enums\Identity\Portal;
use App\Http\Controllers\Auth\DeviceChallengeController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetCodeController;
use App\Http\Controllers\Auth\ResendDeviceCodeController;
use App\Http\Controllers\Auth\ResendPasswordResetCodeController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

/*
|--------------------------------------------------------------------------
| Sign-in routes, shared by every portal
|--------------------------------------------------------------------------
|
| Required from routes/portals/{portal}.php inside the portal's prefix, name and
| `portal.context` group, with `$portal` set. Session handling uses Fortify's controller
| and thin auth controllers (ADR 0005); every rule lives in an action.
|
*/

/** @var Portal $portal */
Route::middleware('guest')->group(function () use ($portal): void {
    Route::inertia('login', "{$portal->value}/auth/login")->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::get('login/verify', [DeviceChallengeController::class, 'show'])->name('login.verify');
    Route::post('login/verify', [DeviceChallengeController::class, 'store'])->middleware('throttle:otp-verify')->name('login.verify.store');
    Route::post('login/verify/resend', ResendDeviceCodeController::class)->middleware('throttle:otp-send')->name('login.verify.resend');

    Route::inertia('forgot-password', "{$portal->value}/auth/forgot-password")->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:otp-send')->name('password.request.store');
    Route::get('reset-password/code', [PasswordResetCodeController::class, 'show'])->name('password.code');
    Route::post('reset-password/code', [PasswordResetCodeController::class, 'store'])->middleware('throttle:otp-verify')->name('password.code.verify');
    Route::post('reset-password/code/resend', ResendPasswordResetCodeController::class)->middleware('throttle:otp-send')->name('password.code.resend');
    Route::get('reset-password', [NewPasswordController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'update'])->name('password.update');

    Route::get('invitations/{token}', ShowInvitation::class)->middleware('throttle:invitations')->name('invitations.show');
    Route::post('invitations/{token}', AcceptInvitation::class)->middleware('throttle:invitations')->name('invitations.accept');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
