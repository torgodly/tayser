<?php

declare(strict_types=1);

use App\Actions\Identity\IssueOtpChallenge;
use App\Actions\Identity\VerifyOtpChallenge;
use App\Enums\Identity\OtpPurpose;
use App\Exceptions\Identity\OtpExpired;
use App\Exceptions\Identity\OtpInvalid;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Exceptions\Identity\SmsQuotaExceeded;
use App\Models\OtpChallenge;
use App\Support\Phone\LibyanPhone;

$phone = fn () => LibyanPhone::parse('0912345678');

describe('IssueOtpChallenge', function () use ($phone): void {
    it('texts a 6-digit code valid for 5 minutes and stores only its hash', function () use ($phone): void {
        $this->freezeSecond();
        $challenge = IssueOtpChallenge::run($phone(), OtpPurpose::NewDeviceSignIn, 'en');
        $code = lastSmsCode('+218912345678');

        expect($code)->toMatch('/^\d{6}$/')
            ->and($challenge->code_hash)->not->toContain($code)
            ->and($challenge->expires_at->equalTo(now()->addSeconds(300)))->toBeTrue()
            ->and($challenge->resend_available_at->equalTo(now()->addSeconds(45)))->toBeTrue()
            ->and(sms()->lastMessageTo('+218912345678'))->toContain('5 minutes');
    });

    it('texts in the recipient locale', function () use ($phone): void {
        IssueOtpChallenge::run($phone(), OtpPurpose::PasswordReset, 'ar');

        expect(sms()->lastMessageTo('+218912345678'))->toContain('رمز تيسير');
    });

    it('refuses a new code within 45 seconds, then replaces the old one', function () use ($phone): void {
        $first = IssueOtpChallenge::run($phone(), OtpPurpose::NewDeviceSignIn, 'en');

        expect(fn () => IssueOtpChallenge::run($phone(), OtpPurpose::NewDeviceSignIn, 'en'))->toThrow(OtpResendTooSoon::class);

        $this->travel(46)->seconds();
        $second = IssueOtpChallenge::run($phone(), OtpPurpose::NewDeviceSignIn, 'en');

        expect($first->refresh()->invalidated_at)->not->toBeNull()
            ->and($second->is($first))->toBeFalse()
            ->and(sms()->sent())->toHaveCount(2);
    });

    it('keeps older reset codes valid when a new one is sent, so nobody can void another\'s code (M3)', function () use ($phone): void {
        $first = IssueOtpChallenge::run($phone(), OtpPurpose::PasswordReset, 'en', replacePrevious: false);
        $firstCode = lastSmsCode('+218912345678');
        $this->travel(46)->seconds();
        IssueOtpChallenge::run($phone(), OtpPurpose::PasswordReset, 'en', replacePrevious: false);

        VerifyOtpChallenge::run($first, $firstCode);

        expect($first->refresh()->consumed_at)->not->toBeNull();
    });

    it('sends at most 10 codes a day to one number, whatever the purpose (M4)', function () use ($phone): void {
        foreach (range(1, 10) as $send) {
            IssueOtpChallenge::run($phone(), $send % 2 === 0 ? OtpPurpose::PasswordReset : OtpPurpose::NewDeviceSignIn, 'en');
            $this->travel(46)->seconds();
        }

        expect(fn () => IssueOtpChallenge::run($phone(), OtpPurpose::NewDeviceSignIn, 'en'))->toThrow(SmsQuotaExceeded::class)
            ->and(sms()->sent())->toHaveCount(10);

        $this->travel(1)->days();
        expect(IssueOtpChallenge::run($phone(), OtpPurpose::NewDeviceSignIn, 'en'))->toBeInstanceOf(OtpChallenge::class);
    });

    it('keeps purposes apart', function () use ($phone): void {
        IssueOtpChallenge::run($phone(), OtpPurpose::NewDeviceSignIn, 'en');

        expect(IssueOtpChallenge::run($phone(), OtpPurpose::PasswordReset, 'en'))->toBeInstanceOf(OtpChallenge::class);
    });
});

describe('VerifyOtpChallenge', function () use ($phone): void {
    it('consumes the challenge on the right code', function () use ($phone): void {
        $challenge = IssueOtpChallenge::run($phone(), OtpPurpose::NewDeviceSignIn, 'en');

        VerifyOtpChallenge::run($challenge, lastSmsCode('+218912345678'));

        expect($challenge->refresh()->consumed_at)->not->toBeNull();
    });

    it('allows 3 attempts, then needs a new code even for the right one', function (): void {
        $challenge = OtpChallenge::factory()->withCode('654321')->create();

        foreach ([2, 1, 0] as $remaining) {
            expect(fn () => VerifyOtpChallenge::run($challenge, '000000'))
                ->toThrow(fn (OtpInvalid $refusal) => expect($refusal->remainingAttempts)->toBe($remaining));
        }

        expect(fn () => VerifyOtpChallenge::run($challenge, '654321'))->toThrow(OtpExpired::class)
            ->and($challenge->refresh()->attempts)->toBe(3);
    });

    it('refuses a code after 5 minutes', function (): void {
        $challenge = OtpChallenge::factory()->withCode('654321')->create();
        $this->travel(301)->seconds();

        expect(fn () => VerifyOtpChallenge::run($challenge, '654321'))->toThrow(OtpExpired::class);
    });

    it('refuses a used or replaced code', function (string $state): void {
        $challenge = OtpChallenge::factory()->withCode('654321')->create([$state => now()]);

        expect(fn () => VerifyOtpChallenge::run($challenge, '654321'))->toThrow(OtpExpired::class);
    })->with(['consumed_at', 'invalidated_at']);
});
