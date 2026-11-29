<?php

declare(strict_types=1);

use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Identity\UserStatus;
use App\Http\Auth\StaffSession;
use App\Models\Branch;
use Database\Factories\UserFactory;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    // Idle timeouts are measured to the second; a wall-clock tick between requests made these flaky.
    $this->freezeSecond();
});

it('sends guests to the portal\'s own sign-in page', function (string $portal): void {
    $this->get(route("{$portal}.dashboard"))->assertRedirect(route("{$portal}.login"));
})->with(['merchant', 'bank', 'admin']);

it('forbids staff from another portal', function (): void {
    $this->actingAs(staffMember(BankRole::Manager))->get(route('merchant.dashboard'))->assertForbidden();
    $this->actingAs(staffMember(MerchantRole::Owner))->get(route('admin.dashboard'))->assertForbidden();
});

it('shows the portal home with explicit, non-sensitive fields only', function (): void {
    $branch = Branch::factory()->create(['name' => 'فرع قرجي']);
    $seller = staffMember(MerchantRole::Seller, branch: $branch);

    $this->actingAs($seller)->get(route('merchant.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/dashboard')
            ->where('greeting.organization', $branch->merchant->trade_name)
            ->where('greeting.branch', 'فرع قرجي')
            ->where('portal', ['key' => 'merchant', 'idle_timeout_minutes' => 30])
            ->where('auth.user.public_id', $seller->public_id)
            ->where('auth.user.role', 'merchant.seller')
            ->where('auth.user.permissions', fn ($permissions): bool => in_array('merchant.sales.create', $permissions->all(), true)
                && ! in_array('merchant.finance.view', $permissions->all(), true))
            ->missing('auth.user.id')
            ->missing('auth.user.phone')
            ->missing('auth.user.password'));
});

it('signs out a user suspended during their session', function (): void {
    $seller = staffMember(MerchantRole::Seller);
    $this->actingAs($seller)->get(route('merchant.dashboard'))->assertOk();

    $seller->forceFill(['status' => UserStatus::Suspended])->save();

    $this->get(route('merchant.dashboard'))->assertRedirect(route('merchant.login'));
    $this->assertGuest();
});

it('ends an idle session after the portal\'s timeout and remembers the page', function (string $portal, TayserRole|BankRole|MerchantRole $role, int $minutes): void {
    $this->actingAs(staffMember($role))->get(route("{$portal}.dashboard"))->assertOk();

    $this->travel($minutes)->minutes();
    $this->get(route("{$portal}.dashboard"))->assertOk();

    $this->travel($minutes * 60 + 1)->seconds();
    $this->get(route("{$portal}.dashboard").'?tab=today')
        ->assertRedirect(route("{$portal}.login"))
        ->assertSessionHas('status', 'session_expired')
        ->assertSessionHas('url.intended', route("{$portal}.dashboard").'?tab=today');
    $this->assertGuest();
})->with([
    'merchant, 30 minutes' => ['merchant', MerchantRole::Seller, 30],
    'bank, 15 minutes' => ['bank', BankRole::CollectionOfficer, 15],
    'admin, 15 minutes' => ['admin', TayserRole::Support, 15],
]);

it('returns to the remembered page after signing in again', function (): void {
    $officer = staffMember(BankRole::CollectionOfficer);
    $token = trustedDeviceToken($officer);
    $this->actingAs($officer)->get(route('bank.dashboard'));
    $this->travel(16)->minutes();
    $this->get(route('bank.dashboard').'?tab=batches')->assertRedirect(route('bank.login'));

    $this->withCookie(StaffSession::DEVICE_COOKIE, $token)
        ->post(route('bank.login.store'), ['phone' => $officer->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('bank.dashboard').'?tab=batches');
});

it('ends every session of a user whose password changed, whatever the session driver (M9)', function (): void {
    expect(config('session.driver'))->toBe('array');
    $seller = staffMember(MerchantRole::Seller);
    $this->actingAs($seller)->get(route('merchant.dashboard'))->assertOk();

    $seller->forceFill(['password' => 'a-brand-new-password'])->save();

    $this->get(route('merchant.dashboard'))->assertRedirect(route('merchant.login'));
    $this->assertGuest();
});

it('keeps an active user signed in through keep-alives while they type (L8)', function (): void {
    $this->actingAs(staffMember(BankRole::CollectionOfficer))->get(route('bank.dashboard'))->assertOk();

    $this->travel(14)->minutes();
    $this->post(route('bank.session.keep-alive'))->assertNoContent();
    $this->travel(14)->minutes();

    $this->get(route('bank.dashboard'))->assertOk();
});

it('throttles keep-alives and refuses them to guests', function (): void {
    $this->post(route('bank.session.keep-alive'))->assertRedirect(route('bank.login'));

    $this->actingAs(staffMember(BankRole::CollectionOfficer));
    foreach (range(1, 4) as $ping) {
        $this->post(route('bank.session.keep-alive'))->assertNoContent();
    }

    $this->post(route('bank.session.keep-alive'))->assertTooManyRequests();
});
