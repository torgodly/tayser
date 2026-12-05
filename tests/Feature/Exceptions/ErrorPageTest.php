<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

/**
 * Error pages (QA MW4 M4): a page request that ends in 403, 404, 419, 429, 500 or 503 gets the translated `error`
 * page with only its status, inside the signed-in member's portal shell; guests are still sent to sign in, and JSON
 * clients keep their JSON errors.
 */
beforeEach(function (): void {
    $this->branch = Orders::branch();

    Route::middleware('web')->get('/_test/boom', fn () => throw new RuntimeException('secret internals at /var/www'));
    Route::middleware('web')->get('/_test/expired', fn () => abort(419));
});

it('shows a seller the drivers page as a 403 error page inside the merchant shell', function (): void {
    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch));

    $this->withHeader('Accept-Language', 'ar')->get(route('merchant.delivery.drivers'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('error')
            ->where('status', 403)
            ->where('portal.key', 'merchant')
            ->where('locale', 'ar')
            ->where('dir', 'rtl')
            ->has('shell.navigation')
            ->whereNot('auth.user', null)
            ->has('translations.errors.403.title'));
});

it('answers an Inertia visit with the error page too', function (): void {
    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch));

    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request())])
        ->get(route('merchant.delivery.drivers'))
        ->assertForbidden()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'error')
        ->assertJsonPath('props.status', 403);
});

it('still sends a guest to sign in', function (): void {
    $this->get(route('merchant.delivery.drivers'))->assertRedirect(route('merchant.login'));
});

it('shows an unknown address in the portal as a 404 page inside the shell', function (): void {
    $this->actingAs(staffMember(MerchantRole::BranchManager, branch: $this->branch));

    $this->get('/merchant/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('error')
            ->where('status', 404)
            ->has('shell.navigation'));
});

it('shows a guest the 404 page in the public frame', function (): void {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('error')
            ->where('status', 404)
            ->where('shell', null)
            ->where('auth.user', null));
});

it('shows a production 500 without any internals', function (): void {
    config(['app.debug' => false]);

    $response = $this->get('/_test/boom');

    $response->assertInternalServerError()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('error')
            ->where('status', 500)
            ->missing('exception')
            ->missing('message'));
    expect($response->getContent())
        ->not->toContain('secret internals')
        ->not->toContain('RuntimeException')
        ->not->toContain('/var/www');
});

it('keeps the debug page for a 500 while APP_DEBUG is on', function (): void {
    config(['app.debug' => true]);

    $response = $this->get('/_test/boom');

    $response->assertInternalServerError();
    expect($response->headers->get('X-Inertia'))->toBeNull()
        ->and($response->getContent())->not->toContain('&quot;component&quot;:&quot;error&quot;');
});

it('shows an expired page as a 419 error page', function (): void {
    $this->get('/_test/expired')
        ->assertStatus(419)
        ->assertInertia(fn (Assert $page): Assert => $page->component('error')->where('status', 419));
});

it('keeps JSON errors for JSON clients', function (): void {
    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch));

    $this->getJson(route('merchant.delivery.drivers'))
        ->assertForbidden()
        ->assertJsonMissingPath('component');
});
