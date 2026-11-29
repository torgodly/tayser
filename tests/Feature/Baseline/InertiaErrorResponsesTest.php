<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Http\Auth\StaffSession;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\ValidatePostSize;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

/**
 * Throttled and oversize requests from the Inertia client come back to the page as translated inline errors, never as
 * the framework's English 429/413 pages in Inertia's error modal (QA MW0-3, MW0-4).
 */
function inertiaHeaders(): array
{
    return ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'Accept-Language' => 'ar'];
}

it('turns a throttled Inertia submission into an Arabic inline error with the wait', function (): void {
    // Each test request is a new session, so the per-address limit (20 a minute) is the one reached here.
    foreach (range(10, 29) as $attempt) {
        $this->withHeaders(inertiaHeaders())->from(route('merchant.password.request'))
            ->post(route('merchant.password.request.store'), ['phone' => '09199999'.$attempt]);
    }

    $response = $this->withHeaders(inertiaHeaders())->from(route('merchant.password.request'))
        ->post(route('merchant.password.request.store'), ['phone' => '0919999930']);

    $response->assertRedirect(route('merchant.password.request'))->assertSessionHasErrors('throttle');
    expect(session('errors')->first('throttle'))->toStartWith('محاولات كثيرة في وقت قصير. حاول مرة أخرى بعد')
        ->not->toContain('Too Many');
});

it('keeps the plain 429 for clients that are not Inertia', function (): void {
    foreach (range(10, 29) as $attempt) {
        $this->post(route('merchant.password.request.store'), ['phone' => '09199999'.$attempt]);
    }

    $this->post(route('merchant.password.request.store'), ['phone' => '0919999930'])->assertTooManyRequests();
});

it('words the wait in minutes when it is a minute or more', function (): void {
    $staff = staffMember(MerchantRole::Seller);

    foreach (range(1, 10) as $attempt) {
        $this->withHeaders(inertiaHeaders())->from(route('merchant.login'))
            ->post(route('merchant.login.store'), ['phone' => $staff->phone->formatE164(), 'password' => 'wrong-password']);
    }

    $this->withHeaders(inertiaHeaders())->from(route('merchant.login'))
        ->post(route('merchant.login.store'), ['phone' => $staff->phone->formatE164(), 'password' => 'wrong-password'])
        ->assertRedirect(route('merchant.login'))
        ->assertSessionHasErrors(['throttle']);

    expect(session('errors')->first('throttle'))->toMatch('/(ثانية|ثوانٍ|ثانيتين|دقيقة|دقيقتين)\.$/u');
});

it('turns an oversize upload into a field error on the page', function (): void {
    Route::middleware('web')->post('/_test/too-large', fn () => throw new PostTooLargeException);

    $this->withHeaders(inertiaHeaders())->from(route('merchant.apply'))
        ->post('/_test/too-large')
        ->assertRedirect(route('merchant.apply'))
        ->assertSessionHasErrors(['file' => 'الملف أكبر من 10 ميغابايت. اختر ملفاً أصغر.']);
});

it('checks the post size after the session starts, so the error can be flashed', function (): void {
    $web = app(Kernel::class)->getMiddlewareGroups()['web'];

    expect(app(Kernel::class)->getGlobalMiddleware())->not->toContain(ValidatePostSize::class)
        ->and(array_search(ValidatePostSize::class, $web, true))->toBeGreaterThan(array_search(StartSession::class, $web, true));
});

it('never sets a remember-me cookie: sessions end on the portal idle timeout (ADR 0003)', function (): void {
    $seller = staffMember(MerchantRole::Seller);
    $token = trustedDeviceToken($seller);

    $rememberToken = $seller->getRememberToken();
    $response = $this->withCookie(StaffSession::DEVICE_COOKIE, $token)
        ->post(route('merchant.login.store'), ['phone' => $seller->phone->formatE164(), 'password' => UserFactory::PASSWORD, 'remember' => 'on'])
        ->assertRedirect(route('merchant.dashboard'));

    expect(collect($response->headers->getCookies())->contains(fn ($cookie): bool => str_starts_with($cookie->getName(), 'remember_web')))->toBeFalse()
        ->and($seller->refresh()->getRememberToken())->toBe($rememberToken);
});
