<?php

declare(strict_types=1);

use App\Actions\LimitIncrease\ApproveLimitIncrease;
use App\Actions\LimitIncrease\ExpireLimitIncreaseRequests;
use App\Actions\LimitIncrease\RecommendLimitIncrease;
use App\Actions\LimitIncrease\RejectLimitIncrease;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason as Reason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Models\AuditEntry;
use App\Notifications\LimitIncrease\LimitIncreaseNotification;
use App\States\LimitIncrease\Approved;
use App\States\LimitIncrease\AwaitingBankManager;
use App\States\LimitIncrease\PartiallyApproved;
use App\States\LimitIncrease\Rejected;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Notification;
use Tests\Support\LimitIncreaseScenario;

beforeEach(function (): void {
    Notification::fake();
    $this->s = new LimitIncreaseScenario;
});

it('lets the officer approve within 50%: the customer\'s limit grows and both sides are told (B4-01, GS4-05)', function (): void {
    $request = $this->s->atBank('500');

    $approved = ApproveLimitIncrease::run($this->s->officer, $request, Lyd::of('500'));
    $customer = $this->s->customer->refresh();

    expect($approved->status)->toBeInstanceOf(Approved::class)
        ->and($approved->approved_amount)->toBe(500_000)
        ->and($approved->previous_ratio_bps)->toBe(3300)
        ->and($approved->approved_ratio_bps)->toBe(4967)
        ->and($approved->decided_by_id)->toBe($this->s->officer->id)
        ->and($approved->next_allowed_at)->toBeNull()
        ->and($customer->limit_ratio_bps)->toBe(4967)
        ->and($customer->available_amount)->toBe(1_490_100)
        ->and(sms()->lastMessageTo($this->s->customerPhone()))->toContain('1,490.10 د.ل')
        ->and(AuditEntry::query()->where('event', AuditEvent::LimitIncreaseApproved->value)->sole()->organization_id)->toBe($this->s->bank->id)
        ->and(AuditEntry::query()->where('event', AuditEvent::CustomerAvailableRecalculated->value)->sole()->properties['reason'])->toBe("limit_increase:{$approved->reference}");
    Notification::assertSentTo($this->s->seller, LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::Approved
        && $n->increaseAmount === 500_000
        && ! array_key_exists('available', $n->toArray($this->s->seller)));
});

it('approves part of a request up to the officer ratio: +750 asked, +510 given, 50% (B-4.3)', function (): void {
    $approved = ApproveLimitIncrease::run($this->s->officer, $this->s->atBank('750'), Lyd::of('510'));

    expect($approved->status)->toBeInstanceOf(PartiallyApproved::class)
        ->and($approved->approved_ratio_bps)->toBe(5000)
        ->and($this->s->customer->refresh()->monthlyLimit()->equals(Lyd::of('1500')))->toBeTrue();
    Notification::assertSentTo($this->s->owner, LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::PartiallyApproved);
});

it('lets nobody approve above the officer ratio alone, the manager included (B-1.2)', function (): void {
    $request = $this->s->atBank('750');

    expect(fn () => ApproveLimitIncrease::run($this->s->officer, $request, Lyd::of('750')))->toThrow(LimitIncreaseScenario::refused(Reason::AboveOfficerAuthority))
        ->and(fn () => ApproveLimitIncrease::run($this->s->manager, $request, Lyd::of('750')))->toThrow(LimitIncreaseScenario::refused(Reason::AboveOfficerAuthority))
        ->and($this->s->customer->refresh()->limit_ratio_bps)->toBeNull();
});

it('reads the officer ratio from the bank\'s limit policy', function (): void {
    $this->s->bank->forceFill(['officer_limit_ratio_bps' => 6000])->save();

    expect(ApproveLimitIncrease::run($this->s->officer, $this->s->atBank('750'), Lyd::of('750'))->approved_ratio_bps)->toBe(5800);
});

it('refuses an amount above the request, zero, or a request not at the bank', function (): void {
    $request = $this->s->atBank('500');

    expect(fn () => ApproveLimitIncrease::run($this->s->officer, $request, Lyd::of('501')))->toThrow(LimitIncreaseScenario::refused(Reason::ExceedsRequested))
        ->and(fn () => ApproveLimitIncrease::run($this->s->officer, $request, Lyd::zero()))->toThrow(LimitIncreaseScenario::refused(Reason::InvalidAmount));

    ApproveLimitIncrease::run($this->s->officer, $request, Lyd::of('500'));
    expect(fn () => ApproveLimitIncrease::run($this->s->officer, $request, Lyd::of('500')))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep))
        ->and(fn () => RejectLimitIncrease::run($this->s->officer, $request, LimitIncreaseRejectionReason::UnstableSalary))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep));
});

it('sends a large increase to the managers with the officer\'s recommendation (B4-02)', function (): void {
    $request = $this->s->atBank('750');

    $approval = RecommendLimitIncrease::run($this->s->officer, $request, Lyd::of('750'), 'سجل سداد جيد ومرتب ثابت');
    $waiting = $request->refresh();

    expect($waiting->status)->toBeInstanceOf(AwaitingBankManager::class)
        ->and($waiting->recommended_by_id)->toBe($this->s->officer->id)
        ->and($waiting->recommended_amount)->toBe(750_000)
        ->and($approval->status)->toBe(ApprovalStatus::Pending)
        ->and($approval->subject?->is($request))->toBeTrue()
        ->and($approval->approverOrganization->is($this->s->bank))->toBeTrue()
        ->and($approval->payload)->toBe(['increase_amount' => 750_000, 'ratio_after_bps' => 5800])
        ->and($approval->reason)->toBe('سجل سداد جيد ومرتب ثابت')
        ->and(AuditEntry::query()->where('event', AuditEvent::LimitIncreaseRecommended->value)->sole()->causer_id)->toBe($this->s->officer->id);
    Notification::assertSentTo([$this->s->manager, $this->s->secondManager], LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::NeedsManager);
    Notification::assertNotSentTo($this->s->officer, LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::NeedsManager);
});

it('refuses a recommendation within the officer ratio, beyond the salary, above the request or without a note', function (): void {
    $request = $this->s->atBank('2100');

    expect(fn () => RecommendLimitIncrease::run($this->s->officer, $request, Lyd::of('400'), 'small'))->toThrow(LimitIncreaseScenario::refused(Reason::WithinOfficerAuthority))
        ->and(fn () => RecommendLimitIncrease::run($this->s->officer, $request, Lyd::of('2100'), 'all of it'))->toThrow(LimitIncreaseScenario::refused(Reason::ExceedsSalary))
        ->and(fn () => RecommendLimitIncrease::run($this->s->officer, $request, Lyd::of('2101'), 'more'))->toThrow(LimitIncreaseScenario::refused(Reason::ExceedsRequested))
        ->and(fn () => RecommendLimitIncrease::run($this->s->officer, $request, Lyd::of('900'), ' '))->toThrow(LimitIncreaseScenario::refused(Reason::NoteRequired))
        ->and($request->refresh()->approvalRequests()->count())->toBe(0);
});

it('lets an officer or manager reject what the bank holds, with a reason; a new request waits 30 days (B4-04)', function (): void {
    $this->freezeSecond();
    $request = $this->s->atBank('750');

    expect(fn () => RejectLimitIncrease::run($this->s->officer, $request, LimitIncreaseRejectionReason::Other, ' '))->toThrow(LimitIncreaseScenario::refused(Reason::NoteRequired));

    $rejected = RejectLimitIncrease::run($this->s->officer, $request, LimitIncreaseRejectionReason::HighDeductionRatio);

    expect($rejected->status)->toBeInstanceOf(Rejected::class)
        ->and($rejected->rejection_reason)->toBe(LimitIncreaseRejectionReason::HighDeductionRatio)
        ->and($rejected->next_allowed_at?->equalTo(now()->addDays(30)))->toBeTrue()
        ->and(sms()->lastMessageTo($this->s->customerPhone()))->toContain('نسبة الاستقطاع عالية')
        ->and($this->s->customer->refresh()->limit_ratio_bps)->toBeNull()
        ->and(AuditEntry::query()->where('event', AuditEvent::LimitIncreaseRejected->value)->sole()->organization_id)->toBe($this->s->bank->id);
    Notification::assertSentTo($this->s->seller, LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::Rejected && $n->nextAllowedAt !== null);
});

it('keeps another note with «سبب آخر»', function (): void {
    $rejected = RejectLimitIncrease::run($this->s->manager, $this->s->atBank('100'), LimitIncreaseRejectionReason::Other, 'تحويل المرتب قيد الإجراء');

    expect($rejected->rejection_note)->toBe('تحويل المرتب قيد الإجراء')
        ->and($rejected->decided_by_id)->toBe($this->s->manager->id);
});

it('decides up to the last second of the bank deadline and refuses at the deadline itself (M1)', function (): void {
    $this->freezeSecond();
    $request = $this->s->atBank('500');
    $other = new LimitIncreaseScenario;
    $late = $other->atBank('100');

    $this->travelTo($request->bank_deadline_at->subSecond());
    expect(ApproveLimitIncrease::run($this->s->officer, $request, Lyd::of('500'))->status)->toBeInstanceOf(Approved::class);

    $this->travelTo($late->bank_deadline_at);
    expect(fn () => ApproveLimitIncrease::run($other->officer, $late, Lyd::of('100')))->toThrow(LimitIncreaseScenario::refused(Reason::DeadlinePassed))
        ->and(fn () => RejectLimitIncrease::run($other->officer, $late, LimitIncreaseRejectionReason::HighDeductionRatio))->toThrow(LimitIncreaseScenario::refused(Reason::DeadlinePassed))
        ->and(fn () => RecommendLimitIncrease::run($other->officer, $late, Lyd::of('100'), 'note'))->toThrow(LimitIncreaseScenario::refused(Reason::DeadlinePassed))
        ->and(ExpireLimitIncreaseRequests::run())->toBe(1);
});
