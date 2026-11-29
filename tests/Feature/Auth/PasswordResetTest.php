<?php

declare(strict_types=1);

use App\Actions\Identity\IssueOtpChallenge;
use App\Actions\Identity\VerifyAccountCode;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Identity\AccountLocked;
use App\Http\Auth\PendingPasswordReset;
use App\Models\AuditEntry;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    // Resend countdowns are asserted to the second; a wall-clock tick between requests made these flaky.
    $this->freezeSecond();
});

it('resets a password by phone code and lets the user sign in with it', function (): void {
    $finance = staffMember(TayserRole::Finance);
    $finance->forceFill(['phone' => '+218911234567'])->save();

    $this->get(route('admin.password.request'))->assertInertia(fn (Assert $page): Assert => $page->component('admin/auth/forgot-password'));
    $this->post(route('admin.password.request.store'), ['phone' => '0911234567'])->assertRedirect(route('admin.password.code'));
    $this->get(route('admin.password.code'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('admin/auth/reset-code')
        ->where('phone', '091 *** 4567'));

    $this->post(route('admin.password.code.verify'), ['code' => lastSmsCode('+218911234567')])->assertRedirect(route('admin.password.reset'));
    $this->get(route('admin.password.reset'))->assertInertia(fn (Assert $page): Assert => $page->component('admin/auth/reset-password'));
    $this->post(route('admin.password.update'), ['password' => 'a-fresh-password', 'password_confirmation' => 'a-fresh-password'])
        ->assertRedirect(route('admin.login'))
        ->assertSessionHas('status', 'password_reset');

    expect(Hash::check('a-fresh-password', (string) $finance->refresh()->password))->toBeTrue()
        ->and(Hash::check(UserFactory::PASSWORD, (string) $finance->password))->toBeFalse();
});

it('looks the same for an unknown number, and never reaches the new-password step', function (): void {
    $this->post(route('admin.password.request.store'), ['phone' => '0919999999'])->assertRedirect(route('admin.password.code'));
    $this->get(route('admin.password.code'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('admin/auth/reset-code')
        ->where('phone', '091 *** 9999')
        ->where('resend_in', 45));

    $this->post(route('admin.password.code.verify'), ['code' => '123456'])
        ->assertSessionHasErrors(['code' => trans_choice('identity.otp.invalid', 2, ['attempts' => 2])]);
    $this->post(route('admin.password.code.verify'), ['code' => '123456']);
    $this->post(route('admin.password.code.verify'), ['code' => '123456'])->assertSessionHasErrors(['code' => __('identity.otp.expired')]);

    $this->get(route('admin.password.reset'))->assertRedirect(route('admin.password.request'));
    expect(sms()->sent())->toBe([]);
});

it('refuses the new-password step without a confirmed code, or after 10 minutes', function (): void {
    $member = staffMember(TayserRole::Content);

    $this->get(route('admin.password.reset'))->assertRedirect(route('admin.password.request'));
    $this->post(route('admin.password.update'), ['password' => 'a-fresh-password', 'password_confirmation' => 'a-fresh-password'])
        ->assertRedirect(route('admin.password.request'));

    $this->post(route('admin.password.request.store'), ['phone' => $member->phone->formatE164()]);
    $this->post(route('admin.password.code.verify'), ['code' => lastSmsCode($member->phone->formatE164())]);
    $this->travel(PendingPasswordReset::VERIFIED_FOR_MINUTES + 1)->minutes();

    $this->get(route('admin.password.reset'))->assertRedirect(route('admin.password.request'));
});

it('validates the number and the new password', function (): void {
    $member = staffMember(TayserRole::Content);

    $this->post(route('admin.password.request.store'), ['phone' => '12345'])->assertSessionHasErrors('phone');

    $this->post(route('admin.password.request.store'), ['phone' => $member->phone->formatE164()]);
    $this->post(route('admin.password.code.verify'), ['code' => lastSmsCode($member->phone->formatE164())]);
    $this->post(route('admin.password.update'), ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
    $this->post(route('admin.password.update'), ['password' => 'a-fresh-password', 'password_confirmation' => 'different-one'])->assertSessionHasErrors('password');
    // Six characters are enough (D9): the rule is length only, no composition.
    $this->post(route('admin.password.update'), ['password' => 'abcdef', 'password_confirmation' => 'abcdef'])->assertSessionHasNoErrors()->assertRedirect(route('admin.login'));
});

it('resends a reset code after 45 seconds', function (): void {
    $member = staffMember(TayserRole::Content);
    $this->post(route('admin.password.request.store'), ['phone' => $member->phone->formatE164()]);

    $this->travel(46)->seconds();
    $this->post(route('admin.password.code.resend'))->assertSessionHas('status', 'code_resent');

    expect(sms()->sent())->toHaveCount(2);
});

it('rate-limits sending codes per address without stopping a shared office at three (QA MW0-4)', function (): void {
    // Each request here is a new session: the 3/min limit is per session and IP, the address alone allows 20.
    foreach (range(10, 29) as $attempt) {
        $this->post(route('admin.password.request.store'), ['phone' => '09199999'.$attempt])->assertRedirect(route('admin.password.code'));
    }

    $this->post(route('admin.password.request.store'), ['phone' => '0919999930'])->assertTooManyRequests();
});

it('shows every number the same resend countdown (M2)', function (): void {
    $this->freezeSecond();
    $member = staffMember(TayserRole::Content);
    $countdown = function (string $phone): int {
        $this->post(route('admin.password.request.store'), ['phone' => $phone]);
        $this->travel(10)->seconds();
        $seconds = 0;
        $this->get(route('admin.password.code'))->assertInertia(function (Assert $page) use (&$seconds): Assert {
            $seconds = $page->toArray()['props']['resend_in'];

            return $page;
        });
        $this->travel(-10)->seconds();

        return $seconds;
    };

    expect($countdown($member->phone->formatE164()))->toBe(35)
        ->and($countdown('0919999999'))->toBe(35);
});

it('keeps the code already sent valid when the form is sent again (M3)', function (): void {
    $member = staffMember(TayserRole::Content);
    $this->post(route('admin.password.request.store'), ['phone' => $member->phone->formatE164()]);
    $code = lastSmsCode($member->phone->formatE164());

    $this->travel(10)->seconds();
    $this->post(route('admin.password.request.store'), ['phone' => $member->phone->formatE164()]);

    $this->post(route('admin.password.code.verify'), ['code' => $code])->assertRedirect(route('admin.password.reset'));
    expect(sms()->sent())->toHaveCount(1);
});

it('counts wrong reset codes toward the account lock (M4)', function (): void {
    $member = staffMember(TayserRole::Content);
    $member->forceFill(['failed_sign_in_attempts' => 3])->save();
    $this->post(route('admin.password.request.store'), ['phone' => $member->phone->formatE164()]);

    $this->post(route('admin.password.code.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
    // The 5th failure locks sign-in, but the reset itself stays on its code page (it is the way out of a lock).
    $this->post(route('admin.password.code.verify'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    expect($member->refresh()->isLocked(now()))->toBeTrue();
});

it('lets a locked account reset its password, which clears the lock (QA MW0-1)', function (): void {
    $member = staffMember(TayserRole::Content);
    $member->forceFill(['locked_until' => now()->addMinutes(15)])->save();

    $this->post(route('admin.password.request.store'), ['phone' => $member->phone->formatE164()])->assertRedirect(route('admin.password.code'));
    expect(sms()->sent())->toHaveCount(1);

    $this->post(route('admin.password.code.verify'), ['code' => lastSmsCode($member->phone->formatE164())])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.password.reset'));
    $this->post(route('admin.password.update'), ['password' => 'unlocked', 'password_confirmation' => 'unlocked'])
        ->assertRedirect(route('admin.login'));

    $member->refresh();
    expect($member->isLocked(now()))->toBeFalse()
        ->and(Hash::check('unlocked', (string) $member->password))->toBeTrue()
        ->and(AuditEntry::query()->where('event', AuditEvent::PasswordReset->value)->latest('id')->firstOrFail()->properties['after']['unlocked'] ?? null)->toBeTrue();

    $this->post(route('admin.login.store'), ['phone' => $member->phone->formatE164(), 'password' => 'unlocked'])
        ->assertSessionDoesntHaveErrors('phone');
});

it('still refuses a sign-in code while the account is locked', function (): void {
    $member = staffMember(TayserRole::Content);
    $member->forceFill(['locked_until' => now()->addMinutes(15)])->save();
    $challenge = IssueOtpChallenge::run($member->phone, OtpPurpose::NewDeviceSignIn, 'ar');

    expect(fn () => VerifyAccountCode::run($member, $challenge, lastSmsCode($member->phone->formatE164())))->toThrow(AccountLocked::class);
});
