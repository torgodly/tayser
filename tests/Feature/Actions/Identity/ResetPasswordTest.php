<?php

declare(strict_types=1);

use App\Actions\Identity\RequestPasswordReset;
use App\Actions\Identity\ResetPassword;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\Portal;
use App\Enums\Identity\SecurityEvent;
use App\Models\AuditEntry;
use App\Models\User;
use App\Notifications\Identity\SecurityEventNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

describe('RequestPasswordReset', function (): void {
    it('texts a reset code to an active member of the portal', function (): void {
        $officer = staffMember(BankRole::CollectionOfficer);

        $challenge = RequestPasswordReset::run(Portal::Bank, '0'.substr($officer->phone->formatE164(), 4));

        expect($challenge?->purpose)->toBe(OtpPurpose::PasswordReset)
            ->and(lastSmsCode($officer->phone->formatE164()))->toMatch('/^\d{6}$/');
    });

    it('silently sends nothing for unknown, inactive or other-portal numbers', function (): void {
        $suspended = User::factory()->withRole(BankRole::Manager)->suspended()->create();
        $banker = staffMember(BankRole::Manager);

        expect(RequestPasswordReset::run(Portal::Bank, '0919999999'))->toBeNull()
            ->and(RequestPasswordReset::run(Portal::Bank, $suspended->phone->formatE164()))->toBeNull()
            ->and(RequestPasswordReset::run(Portal::Merchant, $banker->phone->formatE164()))->toBeNull()
            ->and(sms()->sent())->toBe([]);
    });

    it('does not reveal a recent code by failing within 45 seconds', function (): void {
        $officer = staffMember(BankRole::CollectionOfficer);
        RequestPasswordReset::run(Portal::Bank, $officer->phone->formatE164());

        expect(RequestPasswordReset::run(Portal::Bank, $officer->phone->formatE164()))->toBeNull()
            ->and(sms()->sent())->toHaveCount(1);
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
            ->and(AuditEntry::query()->where('event', AuditEvent::PasswordReset->value)->exists())->toBeTrue();

        Notification::assertSentTo($manager, SecurityEventNotification::class, fn ($n): bool => $n->event === SecurityEvent::PasswordReset);
    });
});
