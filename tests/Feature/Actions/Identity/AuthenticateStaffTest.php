<?php

declare(strict_types=1);

use App\Actions\Identity\AuthenticateStaff;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Portal;
use App\Enums\Identity\SecurityEvent;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Identity\AccountLocked;
use App\Exceptions\Identity\AccountUnavailable;
use App\Exceptions\Identity\InvalidCredentials;
use App\Exceptions\Identity\WrongPortal;
use App\Models\AuditEntry;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Notifications\Identity\SecurityEventNotification;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Notification;

function signIn(User $user, string $password, Portal $portal = Portal::Merchant, ?string $device = null): User
{
    return AuthenticateStaff::run($portal, $user->phone->formatE164(), $password, $device)->user;
}

describe('handle', function (): void {
    it('returns the user for the right phone and password, in any Libyan notation', function (string $typed): void {
        $user = staffMember(MerchantRole::Seller);
        $user->forceFill(['phone' => '+218912345678'])->save();

        expect(AuthenticateStaff::run(Portal::Merchant, $typed, UserFactory::PASSWORD)->user->is($user))->toBeTrue();
    })->with(['0912345678', '091-234-5678', '+218912345678', '218912345678']);

    it('counts down the remaining attempts on a wrong password', function (): void {
        $user = staffMember(MerchantRole::Seller);

        expect(fn () => signIn($user, 'wrong-password'))->toThrow(function (InvalidCredentials $refusal): void {
            expect($refusal->remainingAttempts)->toBe(4)
                ->and($refusal->userMessage())->toContain('4 attempts left');
        });

        expect($user->refresh()->failed_sign_in_attempts)->toBe(1);
    });

    it('locks for exactly 15 minutes on the 5th failure, audits, texts the user and tells the administrators', function (): void {
        Notification::fake();
        $this->freezeSecond();
        $owner = staffMember(MerchantRole::Owner);
        $seller = staffMember(MerchantRole::Seller, $owner->organization);

        foreach (range(1, 4) as $attempt) {
            expect(fn () => signIn($seller, 'nope'))->toThrow(InvalidCredentials::class);
        }

        expect(fn () => signIn($seller, 'nope'))->toThrow(AccountLocked::class)
            ->and($seller->refresh()->locked_until?->equalTo(now()->addMinutes(15)))->toBeTrue()
            ->and(AuditEntry::query()->where('event', AuditEvent::AccountLocked->value)->whereMorphedTo('subject', $seller)->exists())->toBeTrue()
            ->and(sms()->lastMessageTo($seller->phone->formatE164()))->toContain('locked for 15 minutes');

        Notification::assertSentTo($owner, SecurityEventNotification::class, fn ($notification): bool => $notification->event === SecurityEvent::AccountLocked);
        Notification::assertNotSentTo($seller, SecurityEventNotification::class);
    });

    it('refuses even the right password while locked, then accepts it after 15 minutes', function (): void {
        $user = User::factory()->withRole(MerchantRole::Seller)->locked()->create();

        expect(fn () => signIn($user, UserFactory::PASSWORD))->toThrow(AccountLocked::class);

        $this->travel(16)->minutes();

        expect(signIn($user, UserFactory::PASSWORD)->is($user))->toBeTrue();
    });

    it('resets the failure count after a successful sign-in', function (): void {
        $user = staffMember(MerchantRole::Seller);
        $user->forceFill(['failed_sign_in_attempts' => 3])->save();

        signIn($user, UserFactory::PASSWORD);

        expect($user->refresh()->failed_sign_in_attempts)->toBe(0);
    });

    it('answers unknown numbers exactly like known ones, lockout included', function (): void {
        foreach (range(1, 4) as $attempt) {
            expect(fn () => AuthenticateStaff::run(Portal::Merchant, '0919999999', 'whatever'))
                ->toThrow(fn (InvalidCredentials $refusal) => expect($refusal->remainingAttempts)->toBe(5 - $attempt));
        }

        expect(fn () => AuthenticateStaff::run(Portal::Merchant, '0919999999', 'whatever'))->toThrow(AccountLocked::class)
            ->and(fn () => AuthenticateStaff::run(Portal::Merchant, 'not-a-phone', 'whatever'))->toThrow(InvalidCredentials::class);
    });

    it('counts an unknown number once across every notation of it (M1)', function (): void {
        $notations = ['0919999999', '+218919999999', '091-999-9999', '218919999999'];

        foreach ($notations as $attempt => $typed) {
            expect(fn () => AuthenticateStaff::run(Portal::Merchant, $typed, 'whatever'))
                ->toThrow(fn (InvalidCredentials $refusal) => expect($refusal->remainingAttempts)->toBe(4 - $attempt));
        }

        expect(fn () => AuthenticateStaff::run(Portal::Merchant, '0919999999', 'whatever'))->toThrow(AccountLocked::class);
    });

    it('checks a password for invited users with no password, like any other (M2)', function (): void {
        $invited = User::factory()->withRole(MerchantRole::Seller)->invited()->create();
        expect(fn () => signIn($invited, ''))->toThrow(InvalidCredentials::class);
    });

    it('refuses suspended and still-invited accounts only after the password is right', function (): void {
        $suspended = User::factory()->withRole(MerchantRole::Seller)->suspended()->create();
        $invited = User::factory()->withRole(MerchantRole::Seller)->invited()->create();

        expect(fn () => signIn($suspended, UserFactory::PASSWORD))->toThrow(AccountUnavailable::class)
            ->and(fn () => signIn($suspended, 'wrong'))->toThrow(InvalidCredentials::class)
            ->and(fn () => signIn($invited, ''))->toThrow(InvalidCredentials::class);
    });

    it('refuses staff of another portal', function (): void {
        $banker = staffMember(BankRole::Manager);

        expect(fn () => signIn($banker, UserFactory::PASSWORD))->toThrow(WrongPortal::class)
            ->and(signIn($banker, UserFactory::PASSWORD, Portal::Bank)->is($banker))->toBeTrue();
    });
});

describe('trusted browsers (M5)', function (): void {
    it('let the owner in from their trusted browser while an attacker has locked the account', function (): void {
        $manager = staffMember(TayserRole::GeneralManager);
        $device = trustedDeviceToken($manager);

        foreach (range(1, 5) as $attempt) {
            rescue(fn () => signIn($manager, 'attacker-guess', Portal::Admin), report: false);
        }

        expect($manager->refresh()->isLocked(now()))->toBeTrue()
            ->and(fn () => signIn($manager, UserFactory::PASSWORD, Portal::Admin))->toThrow(AccountLocked::class)
            ->and(AuthenticateStaff::run(Portal::Admin, $manager->phone->formatE164(), UserFactory::PASSWORD, $device)->device)->not->toBeNull();
    });

    it('revoke a browser\'s trust after 5 wrong passwords on it, then count against the account', function (): void {
        $seller = staffMember(MerchantRole::Seller);
        $device = trustedDeviceToken($seller);

        foreach (range(1, 4) as $attempt) {
            expect(fn () => signIn($seller, 'wrong', device: $device))
                ->toThrow(fn (InvalidCredentials $refusal) => expect($refusal->remainingAttempts)->toBe(5 - $attempt));
        }

        expect($seller->refresh()->failed_sign_in_attempts)->toBe(0)
            ->and(fn () => signIn($seller, 'wrong', device: $device))->toThrow(InvalidCredentials::class)
            ->and(TrustedDevice::query()->whereBelongsTo($seller)->exists())->toBeFalse()
            ->and($seller->refresh()->failed_sign_in_attempts)->toBe(1)
            ->and(AuditEntry::query()->where('event', AuditEvent::DeviceTrustRevoked->value)->exists())->toBeTrue();
    });

    it('ignore expired trust (90 days)', function (): void {
        $seller = staffMember(MerchantRole::Seller);
        $device = trustedDeviceToken($seller);
        $this->travel(TrustedDevice::LIFETIME_DAYS)->days();

        expect(AuthenticateStaff::run(Portal::Merchant, $seller->phone->formatE164(), UserFactory::PASSWORD, $device)->device)->toBeNull();
    });
});
