<?php

declare(strict_types=1);

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\TayserRole;
use App\Models\AuditEntry;
use App\Models\TayserOrganization;
use App\Support\Audit\AuditContext;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

it('records who, what, on which record, why, before and after, plus IP and user agent from one central place', function (): void {
    $member = staffMember(TayserRole::GeneralManager);
    AuditContext::capture(Request::create('/', 'POST', server: ['REMOTE_ADDR' => '10.1.2.3', 'HTTP_USER_AGENT' => 'Firefox/130']));

    $entry = RecordAuditEntry::run(new AuditRecord(
        event: AuditEvent::DunningDurationsChanged,
        actor: $member,
        organization: $member->organization,
        subject: $member,
        reason: 'Policy review',
        before: ['reminder_days' => 7],
        after: ['reminder_days' => 10],
    ));

    expect($entry->event)->toBe('governance.dunning_durations_changed')
        ->and($entry->causer?->is($member))->toBeTrue()
        ->and($entry->subject?->is($member))->toBeTrue()
        ->and($entry->properties->all())->toMatchArray([
            'reason' => 'Policy review',
            'before' => ['reminder_days' => 7],
            'after' => ['reminder_days' => 10],
            'ip_address' => '10.1.2.3',
            'user_agent' => 'Firefox/130',
        ]);
});

it('stores the organization as a foreign key, so each portal can list its own log (M7)', function (): void {
    $member = staffMember(TayserRole::GeneralManager);
    $other = staffMember(TayserRole::GeneralManager, TayserOrganization::factory()->create());

    foreach ([$member, $other] as $actor) {
        RecordAuditEntry::run(new AuditRecord(AuditEvent::SignedIn, $actor, $actor->organization, $actor));
    }

    expect(AuditEntry::query()->where('organization_id', $member->organization_id)->pluck('causer_id')->all())->toBe([$member->id])
        ->and(AuditEntry::query()->firstOrFail()->organization?->getKey())->toBe($member->organization_id);
});

it('captures the request context through the web middleware', function (): void {
    $this->withHeader('User-Agent', 'Edge/1')->post(route('merchant.login.store'), ['phone' => '0919999999', 'password' => 'x']);

    expect(AuditContext::current())->toMatchArray(['user_agent' => 'Edge/1']);
});

it('keeps audit entries append-only through the model, its builder, the package model and raw SQL (M6)', function (): void {
    // Each raw write runs in a savepoint: PostgreSQL aborts the whole transaction on a trigger error.
    $entry = AuditEntry::factory()->create();

    expect(fn () => $entry->update(['description' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and(fn () => AuditEntry::query()->update(['description' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => AuditEntry::query()->delete())->toThrow(LogicException::class)
        ->and(fn () => DB::transaction(fn () => Activity::query()->whereKey($entry->id)->update(['description' => 'tampered'])))->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::table('activity_log')->delete()))->toThrow(QueryException::class)
        ->and($entry->refresh()->description)->toBe('governance.example');
});

it('writes activitylog entries through the append-only model', function (): void {
    expect(activity()->log('test'))->toBeInstanceOf(AuditEntry::class)
        ->and(config('activitylog.clean_after_days'))->toBeNull();
});

it('refuses to clean the audit log, whatever the age (M6)', function (): void {
    AuditEntry::factory()->create();

    expect(fn () => $this->artisan('activitylog:clean', ['--days' => 1, '--force' => true])->run())->toThrow(LogicException::class)
        ->and(AuditEntry::query()->count())->toBe(1);
});
