<?php

declare(strict_types=1);

use App\Actions\Identity\RequestPasswordReset;
use App\Actions\Identity\ResetPassword;
use App\Actions\Identity\VerifyOtpChallenge;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\Portal;
use App\Enums\Identity\ResetCodeRequest;
use App\Enums\Identity\SecurityEvent;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Exceptions\Identity\SmsQuotaExceeded;
use App\Models\AuditEntry;
use App\Models\User;
use App\Notifications\Identity\SecurityEventNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

describe('RequestPasswordReset', function (): void {
    it('texts a reset code to an active member of the portal', function (): void {
        $officer = staffMember(BankRole::CollectionOfficer);

        $dispatch = RequestPasswordReset::run(Portal::Bank, '0'.substr($officer->phone->formatE164(), 4), ResetCodeRequest::Form);

        expect($dispatch->challenge?->purpose)->toBe(OtpPurpose::PasswordReset)
            ->and(lastSmsCode($officer->phone->formatE164()))->toMatch('/^\d{6}$/');
    });

    it('sends nothing for unknown, inactive or other-portal numbers, yet answers on the same clock (M2)', function (): void {
        $this->freezeSecond();
        $suspended = User::factory()->withRole(BankRole::Manager)->suspended()->create();
        $banker = staffMember(BankRole::Manager);
        $known = staffMember(BankRole::CollectionOfficer);

        $answers = collect(['0919999999', $suspended->phone->formatE164(), $banker->phone->formatE164()])
            ->map(fn (string $phone) => RequestPasswordReset::run($phone === $banker->phone->formatE164() ? Portal::Merchant : Portal::Bank, $phone, ResetCodeRequest::Form));
        $real = RequestPasswordReset::run(Portal::Bank, $known->phone->formatE164(), ResetCodeRequest::Form);

        expect($answers->every(fn ($dispatch): bool => $dispatch->challenge === null))->toBeTrue()
            ->and($answers->map(fn ($dispatch) => $dispatch->resendAvailableAt->getTimestamp())->unique()->all())->toBe([$real->resendAvailableAt->getTimestamp()])
            ->and(sms()->sent())->toHaveCount(1);
    });

    it('reuses the open code when the form is sent again, instead of voiding it (M3)', function (): void {
        $officer = staffMember(BankRole::CollectionOfficer);
        $first = RequestPasswordReset::run(Portal::Bank, $officer->phone->formatE164(), ResetCodeRequest::Form);
        $code = lastSmsCode($officer->phone->formatE164());

        $this->travel(2)->minutes();
        $again = RequestPasswordReset::run(Portal::Bank, $officer->phone->formatE164(), ResetCodeRequest::Form);

        expect($again->challenge?->is($first->challenge))->toBeTrue()
            ->and(sms()->sent())->toHaveCount(1);
        VerifyOtpChallenge::run($first->challenge, $code);
    });

    it('refuses an early resend for every number alike, then sends after 45 seconds', function (string $kind): void {
        $phone = $kind === 'known' ? staffMember(BankRole::CollectionOfficer)->phone->formatE164() : '0919999999';
        RequestPasswordReset::run(Portal::Bank, $phone, ResetCodeRequest::Form);

        expect(fn () => RequestPasswordReset::run(Portal::Bank, $phone, ResetCodeRequest::Resend))->toThrow(OtpResendTooSoon::class);

        $this->travel(46)->seconds();
        expect(RequestPasswordReset::run(Portal::Bank, $phone, ResetCodeRequest::Resend)->resendAvailableAt->isFuture())->toBeTrue();
    })->with(['known', 'unknown']);

    it('spends the daily SMS quota for unknown numbers too (M4)', function (): void {
        foreach (range(1, 10) as $send) {
            RequestPasswordReset::run(Portal::Bank, '0919999999', $send === 1 ? ResetCodeRequest::Form : ResetCodeRequest::Resend);
            $this->travel(46)->seconds();
        }

        expect(fn () => RequestPasswordReset::run(Portal::Bank, '0919999999', ResetCodeRequest::Resend))->toThrow(SmsQuotaExceeded::class);
    });
});

describe('ResetPassword', function (): void {
    it('sets the password, unlocks, signs out everywhere, forgets devices, audits and notifies', function (): void {
        Notification::fake();
        config(['session.driver' => 'database']);
        $manager = staffMember(BankRole::Manager);
        $officer = User::factory()->withRole(BankRole::CollectionOfficer, $manager->organization)->locked()->create();
        trustedDeviceToken($officer);
        DB::table('sessions')->insert(['id' => 'old', 'user_id' => $officer->id, 'payload' => '', 'last_activity' => time()]);

        ResetPassword::run($officer, 'brand-new-password-1');

        $officer->refresh();
        expect(Hash::check('brand-new-password-1', (string) $officer->password))->toBeTrue()
            ->and($officer->locked_until)->toBeNull()
            ->and($officer->trustedDevices()->count())->toBe(0)
            ->and(DB::table('sessions')->where('user_id', $officer->id)->count())->toBe(0)
            ->and($officer->getRememberToken())->not->toBeNull()
            ->and(AuditEntry::query()->where('event', AuditEvent::PasswordReset->value)->exists())->toBeTrue();

        Notification::assertSentTo($manager, SecurityEventNotification::class, fn ($n): bool => $n->event === SecurityEvent::PasswordReset);
    });
});
