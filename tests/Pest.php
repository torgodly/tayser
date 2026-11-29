<?php

declare(strict_types=1);

use App\Contracts\StaffRole;
use App\Models\Branch;
use App\Models\Contracts\Organization;
use App\Models\MerchantApplication;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\Sms\ArraySmsGateway;
use App\Support\Sms\SmsGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Tests\Support\Concurrency;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests share one deterministic setup: a lazily refreshed database, no stray
| outbound HTTP, no real sleeping, and an in-memory SMS gateway (SMS_DRIVER=array).
|
*/

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->beforeEach(function (): void {
        Http::preventStrayRequests();
        Sleep::fake(syncWithCarbon: true);
    })
    ->in('Feature');

/*
| PostgreSQL concurrency tests run forked processes against committed data, so they cannot use
| the transactional refresh; they are skipped on SQLite (tests/Support/Concurrency.php).
*/
pest()->extend(TestCase::class)
    ->group('pg-concurrency')
    ->beforeEach(function (): void {
        Http::preventStrayRequests();
        Concurrency::prepare();
    })
    ->afterEach(fn () => Concurrency::cleanUp())
    ->in('Concurrency');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

/**
 * The in-memory SMS gateway bound for tests.
 */
function sms(): ArraySmsGateway
{
    $gateway = app(SmsGateway::class);
    assert($gateway instanceof ArraySmsGateway);

    return $gateway;
}

/**
 * The 6-digit code in the last SMS sent to a phone number.
 */
function lastSmsCode(string $e164): string
{
    preg_match('/\b(\d{6})\b/', (string) sms()->lastMessageTo($e164), $matches);

    return $matches[1] ?? throw new RuntimeException("No code was texted to {$e164}.");
}

/**
 * An active staff member holding the role, in the given organization (or a new one of the role's portal).
 */
function staffMember(StaffRole $role, (Organization&Model)|null $organization = null, ?Branch $branch = null): User
{
    $factory = User::factory()->withRole($role, $organization ?? $branch?->merchant);

    return ($branch === null ? $factory : $factory->inBranch($branch))->create();
}

/**
 * Trusts a browser for the user and returns the plain device-cookie token.
 */
function trustedDeviceToken(User $user): string
{
    $token = Str::random(64);
    TrustedDevice::factory()->for($user)->withToken($token)->create();

    return $token;
}

/**
 * The test case with a verified store applicant in the session (MW-0.4 step 0.2 done).
 */
function applicantSession(TestCase $test, MerchantApplication $application): TestCase
{
    return $test->withSession(['onboarding.applicant' => [
        'phone' => $application->owner_phone,
        'application' => $application->public_id,
        'verified_at' => now()->getTimestamp(),
    ]]);
}
