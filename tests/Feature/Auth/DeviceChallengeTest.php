<?php

declare(strict_types=1);

use App\Enums\Identity\BankRole;
use App\Enums\Identity\SecurityEvent;
use App\Enums\Identity\UserStatus;
use App\Http\Auth\StaffSession;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Notifications\Identity\SecurityEventNotification;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function startBankSignIn(User $user): void
{
    test()->post(route('bank.login.store'), ['phone' => $user->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('bank.login.verify'));
}

beforeEach(function (): void {
    // Resend countdowns are asserted to the second; freeze the clock so a tick cannot change them.
    $this->freezeSecond();
});

it('shows the masked number and the resend countdown', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    $officer->forceFill(['phone' => '+218921234567'])->save();
    startBankSignIn($officer);

    $this->get(route('bank.login.verify'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('bank/auth/verify-device')
            ->where('phone', '092 ••• 4567')
            ->where('resend_in', 45));
});

it('trusts the device, signs in and notifies the manager on the right code', function (): void {
    Notification::fake();
    $manager = staffMember(BankRole::Manager);
    $officer = staffMember(BankRole::ActivationOfficer, $manager->organization);
    startBankSignIn($officer);

    $response = $this->post(route('bank.login.verify.store'), ['code' => lastSmsCode($officer->phone->formatE164())])
        ->assertRedirect(route('bank.dashboard'))
        ->assertCookie(StaffSession::DEVICE_COOKIE);

    $this->assertAuthenticatedAs($officer);
    $device = TrustedDevice::query()->whereBelongsTo($officer)->sole();
    expect($device->fingerprint_hash)->toBe(TrustedDevice::hashToken((string) $response->getCookie(StaffSession::DEVICE_COOKIE)?->getValue()));
    Notification::assertSentTo($manager, SecurityEventNotification::class, fn ($n): bool => $n->event === SecurityEvent::NewDeviceSignIn);
});

it('stays signed out on a wrong code and counts down attempts', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    startBankSignIn($officer);

    $this->from(route('bank.login.verify'))
        ->post(route('bank.login.verify.store'), ['code' => '000000'])
        ->assertRedirect(route('bank.login.verify'))
        ->assertSessionHasErrors(['code' => trans_choice('identity.otp.invalid', 2, ['attempts' => 2])]);
    $this->assertGuest();

    $this->post(route('bank.login.verify.store'), ['code' => '12'])->assertSessionHasErrors('code');
});

it('resends a code only after 45 seconds', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    startBankSignIn($officer);
    $first = lastSmsCode($officer->phone->formatE164());

    $this->post(route('bank.login.verify.resend'))->assertSessionHasErrors('code');

    $this->travel(46)->seconds();
    $this->post(route('bank.login.verify.resend'))->assertSessionHas('status', 'code_resent');

    $this->post(route('bank.login.verify.store'), ['code' => $first])->assertSessionHasErrors('code');
    $this->post(route('bank.login.verify.store'), ['code' => lastSmsCode($officer->phone->formatE164())])
        ->assertRedirect(route('bank.dashboard'));
});

it('reuses the code just sent when the password is submitted again', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    startBankSignIn($officer);
    startBankSignIn($officer);

    expect(sms()->sent())->toHaveCount(1);
});

it('sends visitors without a pending sign-in back to the sign-in page', function (string $method, string $route): void {
    $this->call($method, route($route), ['code' => '123456'])->assertRedirect(route('bank.login'));
})->with([['GET', 'bank.login.verify'], ['POST', 'bank.login.verify.store'], ['POST', 'bank.login.verify.resend']]);

it('keeps a pending sign-in inside its portal', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    startBankSignIn($officer);

    $this->get(route('merchant.login.verify'))->assertRedirect(route('merchant.login'));
});

it('rate-limits code attempts', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    startBankSignIn($officer);

    foreach (range(1, 30) as $attempt) {
        $this->post(route('bank.login.verify.store'), ['code' => '000000']);
    }

    $this->post(route('bank.login.verify.store'), ['code' => '000000'])->assertTooManyRequests();
});

it('counts wrong and used-up codes toward the account lock (M4, L3)', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    startBankSignIn($officer);

    foreach (range(1, 4) as $attempt) {
        $this->post(route('bank.login.verify.store'), ['code' => '000000'])->assertSessionHasErrors('code');
    }

    $this->post(route('bank.login.verify.store'), ['code' => '000000'])
        ->assertRedirect(route('bank.login'))
        ->assertSessionHasErrors(['phone' => trans_choice('identity.sign_in.locked', 15, ['minutes' => 15])]);

    expect($officer->refresh()->isLocked(now()))->toBeTrue()
        ->and(sms()->lastMessageTo($officer->phone->formatE164()))->toContain('locked');
    $this->assertGuest();
    $this->post(route('bank.login.store'), ['phone' => $officer->phone->formatE164(), 'password' => UserFactory::PASSWORD])
        ->assertSessionHasErrors('phone');
});

it('re-checks the account after the code: a user suspended meanwhile is not signed in (L4)', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    startBankSignIn($officer);
    $officer->forceFill(['status' => UserStatus::Suspended])->save();

    $this->post(route('bank.login.verify.store'), ['code' => lastSmsCode($officer->phone->formatE164())])
        ->assertRedirect(route('bank.login'))
        ->assertSessionHasErrors(['phone' => __('identity.sign_in.unavailable')]);

    $this->assertGuest();
    expect(TrustedDevice::query()->whereBelongsTo($officer)->exists())->toBeFalse();
});

it('sets a device cookie that lasts as long as the trust, 90 days', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    startBankSignIn($officer);

    $cookie = $this->post(route('bank.login.verify.store'), ['code' => lastSmsCode($officer->phone->formatE164())])
        ->getCookie(StaffSession::DEVICE_COOKIE);

    expect($cookie?->getExpiresTime())->toBe(now()->addDays(TrustedDevice::LIFETIME_DAYS)->getTimestamp())
        ->and($cookie?->isHttpOnly())->toBeTrue();
});
