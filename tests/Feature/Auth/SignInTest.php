<?php

declare(strict_types=1);

use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Http\Auth\StaffSession;
use App\Models\AuditEntry;
use Database\Factories\UserFactory;
use Inertia\Testing\AssertableInertia as Assert;

it('shows each portal its own sign-in page', function (string $portal): void {
    $this->get(route("{$portal}.login"))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component("{$portal}/auth/login")
            ->where('portal.key', $portal)
            ->where('auth.user', null));
})->with(['merchant', 'bank', 'admin']);

it('signs a known device straight in and audits it', function (): void {
    $seller = staffMember(MerchantRole::Seller);
    $token = trustedDeviceToken($seller);

    $this->withCookie(StaffSession::DEVICE_COOKIE, $token)
        ->post(route('merchant.login.store'), ['phone' => $seller->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('merchant.dashboard'));

    $this->assertAuthenticatedAs($seller);
    expect($seller->refresh()->last_login_at)->not->toBeNull()
        ->and(AuditEntry::query()->where('event', AuditEvent::SignedIn->value)->whereMorphedTo('causer', $seller)->exists())->toBeTrue();
});

it('sends a new device to the code page without signing in', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);

    $this->post(route('bank.login.store'), ['phone' => $officer->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('bank.login.verify'));

    $this->assertGuest();
    expect(lastSmsCode($officer->phone->formatE164()))->toMatch('/^\d{6}$/');
});

it('tells how many attempts are left, then locks after 5', function (): void {
    $member = staffMember(TayserRole::Support);

    $this->from(route('admin.login'))
        ->post(route('admin.login.store'), ['phone' => $member->phone->formatE164(), 'password' => 'wrong-one'])
        ->assertRedirect(route('admin.login'))
        ->assertSessionHasErrors(['phone' => trans_choice('identity.sign_in.invalid', 4, ['attempts' => 4, 'minutes' => 15])]);

    foreach (range(1, 4) as $attempt) {
        $this->post(route('admin.login.store'), ['phone' => $member->phone->formatE164(), 'password' => 'wrong-one']);
    }

    $this->post(route('admin.login.store'), ['phone' => $member->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertSessionHasErrors(['phone' => trans_choice('identity.sign_in.locked', 15, ['minutes' => 15])]);
    $this->assertGuest();
});

it('shows Arabic messages to Arabic browsers', function (): void {
    $this->withHeader('Accept-Language', 'ar')
        ->post(route('merchant.login.store'), ['phone' => '0919999999', 'password' => 'whatever'])
        ->assertSessionHasErrors(['phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة. بقيت 4 محاولات قبل قفل الحساب 15 دقيقة.']);

    $this->withHeader('Accept-Language', 'ar')
        ->post(route('merchant.login.store'), [])
        ->assertSessionHasErrors(['phone' => 'حقل رقم الهاتف مطلوب.']);
});

it('refuses staff of another portal on this portal\'s sign-in', function (): void {
    $banker = staffMember(BankRole::Manager);

    $this->post(route('merchant.login.store'), ['phone' => $banker->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertSessionHasErrors(['phone' => __('identity.sign_in.wrong_portal')]);
    $this->assertGuest();
});

it('validates the sign-in input', function (): void {
    $this->post(route('merchant.login.store'), ['phone' => '', 'password' => ''])
        ->assertSessionHasErrors(['phone', 'password']);
});

it('returns to the page that asked for sign-in, but never into another portal', function (): void {
    $seller = staffMember(MerchantRole::Seller);
    $token = trustedDeviceToken($seller);

    $this->get(route('merchant.dashboard'))->assertRedirect(route('merchant.login'));
    $this->withCookie(StaffSession::DEVICE_COOKIE, $token)
        ->post(route('merchant.login.store'), ['phone' => $seller->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('merchant.dashboard'));

    $this->post(route('merchant.logout'));
    $this->withSession(['url.intended' => route('bank.dashboard')])
        ->withCookie(StaffSession::DEVICE_COOKIE, $token)
        ->post(route('merchant.login.store'), ['phone' => $seller->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('merchant.dashboard'));
});

it('signs out back to the portal\'s sign-in page', function (): void {
    $seller = staffMember(MerchantRole::Seller);

    $this->actingAs($seller)->post(route('merchant.logout'))->assertRedirect(route('merchant.login'));
    $this->assertGuest();
});

it('sends signed-in staff away from sign-in pages to their own portal', function (): void {
    $this->actingAs(staffMember(BankRole::Manager))
        ->get(route('merchant.login'))
        ->assertRedirect(route('bank.dashboard'));
});

it('rate-limits sign-in attempts per number and address', function (): void {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('merchant.login.store'), ['phone' => "09199999{$attempt}0", 'password' => 'x'])->assertStatus(302);
    }

    $this->post(route('merchant.login.store'), ['phone' => '0919999990', 'password' => 'x'])->assertStatus(302);

    foreach (range(1, 20) as $attempt) {
        $this->post(route('merchant.login.store'), ['phone' => '0919999990', 'password' => 'x']);
    }

    $this->post(route('merchant.login.store'), ['phone' => '0919999990', 'password' => 'x'])->assertTooManyRequests();
});

it('lets the owner in from a trusted browser while an attacker has locked the account (M5)', function (): void {
    $manager = staffMember(TayserRole::GeneralManager);
    $token = trustedDeviceToken($manager);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('admin.login.store'), ['phone' => $manager->phone->formatE164(), 'password' => 'attacker-guess']);
    }

    $this->post(route('admin.login.store'), ['phone' => $manager->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertSessionHasErrors('phone');
    $this->withCookie(StaffSession::DEVICE_COOKIE, $token)
        ->post(route('admin.login.store'), ['phone' => $manager->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($manager);
});
