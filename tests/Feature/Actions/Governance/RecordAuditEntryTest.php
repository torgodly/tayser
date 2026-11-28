<?php

declare(strict_types=1);

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\TayserRole;
use App\Models\AuditEntry;
use App\Support\Audit\AuditContext;
use Illuminate\Http\Request;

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
            'organization_type' => 'tayser',
            'organization_id' => $member->organization_id,
            'reason' => 'Policy review',
            'before' => ['reminder_days' => 7],
            'after' => ['reminder_days' => 10],
            'ip_address' => '10.1.2.3',
            'user_agent' => 'Firefox/130',
        ]);
});

it('captures the request context through the web middleware', function (): void {
    $this->withHeader('User-Agent', 'Edge/1')->post(route('merchant.login.store'), ['phone' => '0919999999', 'password' => 'x']);

    expect(AuditContext::current())->toMatchArray(['user_agent' => 'Edge/1']);
});

it('keeps audit entries append-only', function (): void {
    $entry = AuditEntry::factory()->create();

    expect(fn () => $entry->update(['description' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and($entry->refresh()->description)->toBe('governance.example');
});
