<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\OtpPurpose;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Models\OtpChallenge;
use App\Support\Identity\SmsQuota;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Sends a fresh 6-digit code by SMS. A new code is refused until 45 seconds after the previous
 * one (ADR 0003 §5) and counts against the number's daily SMS quota. Sign-in codes replace the
 * open one; reset codes leave older open codes valid, so nobody can void a victim's code by
 * requesting another (each session verifies only the code it was given).
 */
class IssueOtpChallenge
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    public function handle(PhoneNumber $phone, OtpPurpose $purpose, string $locale, bool $replacePrevious = true): OtpChallenge
    {
        $code = str_pad((string) random_int(0, 999_999), OtpChallenge::CODE_LENGTH, '0', STR_PAD_LEFT);

        return DB::transaction(function () use ($phone, $purpose, $locale, $code, $replacePrevious): OtpChallenge {
            $previous = OtpChallenge::query()->where('phone', $phone->formatE164())->where('purpose', $purpose)
                ->whereNull('consumed_at')->whereNull('invalidated_at')->lockForUpdate()->get();

            $latest = $previous->sortByDesc('id')->first();

            if ($latest !== null && $latest->secondsUntilResend(now()) > 0) {
                throw new OtpResendTooSoon($latest->secondsUntilResend(now()));
            }

            SmsQuota::consume($phone);

            if ($replacePrevious) {
                $previous->each(fn (OtpChallenge $open): bool => $open->forceFill(['invalidated_at' => now()])->save());
            }

            $challenge = OtpChallenge::query()->create([
                'phone' => $phone,
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addSeconds(OtpChallenge::TTL_SECONDS),
                'resend_available_at' => now()->addSeconds(OtpChallenge::RESEND_AFTER_SECONDS),
            ]);

            DB::afterCommit(fn () => $this->sms->send($phone, __('identity.sms.code', [
                'code' => $code,
                'minutes' => intdiv(OtpChallenge::TTL_SECONDS, 60),
            ], $locale)));

            return $challenge;
        });
    }
}
