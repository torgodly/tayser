<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Phone\LibyanPhone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Named rate limiters. Every web route runs `web`; sign-in, code and invitation endpoints add
 * a tighter limiter on top (ADR 0003 §7). Account lockout is separate (AuthenticateStaff).
 */
class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('web', fn (Request $request): Limit => Limit::perMinute(300)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(10)->by('login:'.$this->phoneKey($request).'|'.$request->ip()),
            Limit::perMinute(30)->by('login-ip:'.$request->ip()),
        ]);

        RateLimiter::for('otp-verify', fn (Request $request): array => [
            Limit::perMinute(10)->by('otp-verify:'.$request->session()->getId().'|'.$request->ip()),
            Limit::perMinute(30)->by('otp-verify-ip:'.$request->ip()),
        ]);

        RateLimiter::for('otp-send', fn (Request $request): array => array_filter([
            // Per session and IP, not bare IP: offices and carrier NAT share one address (QA MW0-4).
            Limit::perMinute(3)->by('otp-send:'.$request->session()->getId().'|'.$request->ip()),
            Limit::perMinute(20)->by('otp-send-ip:'.$request->ip()),
            Limit::perHour(10)->by('otp-send-session:'.$request->session()->getId()),
            $request->filled('phone') ? Limit::perHour(10)->by('otp-send-phone:'.$this->phoneKey($request)) : null,
        ]));

        RateLimiter::for('invitations', fn (Request $request): Limit => Limit::perMinute(10)
            ->by('invitations:'.$request->ip()));

        // The public store application (MW-0.4): steps, scans and uploads per session and per IP.
        RateLimiter::for('applicant', fn (Request $request): array => [
            Limit::perMinute(60)->by('applicant:'.$request->session()->getId()),
            Limit::perMinute(120)->by('applicant-ip:'.$request->ip()),
        ]);

        RateLimiter::for('keep-alive', fn (Request $request): Limit => Limit::perMinute(4)
            ->by('keep-alive:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('governance', fn (Request $request): Limit => Limit::perMinute(20)
            ->by('governance:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }

    /**
     * Every notation of one number shares a key (`0912…`, `+218912…`), so limits cannot be
     * dodged, nor numbers told apart, by reformatting.
     */
    private function phoneKey(Request $request): string
    {
        return LibyanPhone::key($request->string('phone')->toString());
    }
}
