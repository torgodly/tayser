<?php

declare(strict_types=1);

use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Exceptions\Identity\OtpInvalid;
use App\Exceptions\Orders\OrderRefusal;
use App\Exceptions\Organizations\OnboardingRefused;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;

/**
 * Domain refusals are expected business answers: never reported (logged as ERROR), still rendered as field errors.
 */
beforeEach(function (): void {
    Route::middleware('web')->post('/_test/refusal', fn () => throw new OrderRefusal(OrderRefusalReason::DeadlinePassed));
});

it('never reports a domain refusal', function (Throwable $refusal): void {
    expect(app(ExceptionHandler::class)->shouldReport($refusal))->toBeFalse();
})->with([
    'order' => fn () => new OrderRefusal(OrderRefusalReason::DeadlinePassed),
    'catalog' => fn () => new CatalogRefusal(CatalogRefusalReason::InsufficientStock),
    'onboarding' => fn () => new OnboardingRefused(OnboardingRefusalReason::PhoneRegistered),
    'otp' => fn () => new OtpInvalid(2),
]);

it('still reports a real fault', function (): void {
    expect(app(ExceptionHandler::class)->shouldReport(new RuntimeException('boom')))->toBeTrue();
});

it('still renders a refusal as a 422 for JSON and a field error on the page, without reporting it', function (): void {
    Exceptions::fake();

    $this->postJson('/_test/refusal')->assertUnprocessable()->assertJsonValidationErrors('order');
    $this->from('/somewhere')->post('/_test/refusal')->assertRedirect('/somewhere')->assertSessionHasErrors('order');

    Exceptions::assertNothingReported();
});
