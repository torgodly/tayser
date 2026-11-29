<?php

declare(strict_types=1);

use App\Actions\Governance\CancelApproval;
use App\Actions\Governance\DecideApproval;
use App\Actions\LimitIncrease\ApproveLimitIncrease;
use App\Actions\LimitIncrease\DecideLimitIncreaseRecommendation;
use App\Actions\LimitIncrease\ExpireLimitIncreaseRequests;
use App\Actions\LimitIncrease\RecommendLimitIncrease;
use App\Actions\LimitIncrease\RejectLimitIncrease;
use App\Data\LimitIncrease\ManagerLimitDecision;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason as Reason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Enums\LimitIncrease\LimitIncreaseStage;
use App\Exceptions\Governance\SelfApprovalNotAllowed;
use App\Models\ApprovalRequest;
use App\Models\AuditEntry;
use App\Notifications\LimitIncrease\LimitIncreaseNotification;
use App\States\LimitIncrease\Approved;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\States\LimitIncrease\Expired;
use App\States\LimitIncrease\PartiallyApproved;
use App\States\LimitIncrease\Rejected;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\LimitIncreaseScenario;

beforeEach(function (): void {
    Notification::fake();
    $this->s = new LimitIncreaseScenario;
    $this->request = $this->s->atBank('750');
    $this->approval = RecommendLimitIncrease::run($this->s->officer, $this->request, Lyd::of('750'), 'Steady salary, clean history');
});

it('applies the recommendation once a manager approves it: 33% → 58%, 990.00 → 1,740.00 (B4-03, GS4-06)', function (): void {
    $approved = DecideLimitIncreaseRecommendation::run($this->s->manager, $this->request, ManagerLimitDecision::approve(note: 'موافق'));

    expect($approved->status)->toBeInstanceOf(Approved::class)
        ->and($approved->decided_by_id)->toBe($this->s->manager->id)
        ->and($approved->recommended_by_id)->toBe($this->s->officer->id)
        ->and($approved->approved_ratio_bps)->toBe(5800)
        ->and($this->s->customer->refresh()->monthlyLimit()->equals(Lyd::of('1740')))->toBeTrue()
        ->and($this->approval->refresh()->status)->toBe(ApprovalStatus::Approved)
        ->and($this->approval->decided_by_id)->toBe($this->s->manager->id)
        ->and(sms()->lastMessageTo($this->s->customerPhone()))->toContain('1,740.00 د.ل');
});

it('lets the manager approve another amount up to the request (B-4.3 «نسبة أخرى»)', function (): void {
    $partial = DecideLimitIncreaseRecommendation::run($this->s->manager, $this->request, ManagerLimitDecision::approve(Lyd::of('600')));

    expect($partial->status)->toBeInstanceOf(PartiallyApproved::class)
        ->and($partial->approved_amount)->toBe(600_000)
        ->and($partial->approved_ratio_bps)->toBe(5300)
        ->and(fn () => DecideLimitIncreaseRecommendation::run($this->s->secondManager, $this->request, ManagerLimitDecision::approve()))
        ->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep));
});

it('refuses a manager amount above the request and changes nothing', function (): void {
    expect(fn () => DecideLimitIncreaseRecommendation::run($this->s->manager, $this->request, ManagerLimitDecision::approve(Lyd::of('800'))))
        ->toThrow(LimitIncreaseScenario::refused(Reason::ExceedsRequested))
        ->and($this->request->refresh()->status)->toBeInstanceOf(AwaitingBankManager::class)
        ->and($this->request->approved_amount)->toBeNull()
        ->and($this->approval->refresh()->status)->toBe(ApprovalStatus::Pending);
});

it('applies the recommended amount when approved through the approvals inbox', function (): void {
    DecideApproval::run($this->s->manager, $this->approval, ApprovalDecision::Approve);

    expect($this->request->refresh()->status)->toBeInstanceOf(Approved::class)
        ->and($this->request->approved_amount)->toBe(750_000);
});

it('records a manager rejection with its reason on both the request and the approval (B4-04)', function (): void {
    $rejected = DecideLimitIncreaseRecommendation::run($this->s->manager, $this->request, ManagerLimitDecision::reject(LimitIncreaseRejectionReason::LateRepayments));

    expect($rejected->status)->toBeInstanceOf(Rejected::class)
        ->and($rejected->next_allowed_at)->not->toBeNull()
        ->and($this->approval->refresh()->status)->toBe(ApprovalStatus::Rejected)
        ->and($this->approval->decision_note)->toBe(LimitIncreaseRejectionReason::LateRepayments->label())
        ->and($this->s->customer->refresh()->limit_ratio_bps)->toBeNull();
});

it('needs a manager other than the recommender: the maker sees it read-only (B-1.3)', function (): void {
    $other = new LimitIncreaseScenario;
    $request = $other->atBank('900');
    RecommendLimitIncrease::run($other->manager, $request, Lyd::of('900'), 'Recommended by a manager');

    expect(fn () => DecideLimitIncreaseRecommendation::run($other->manager, $request, ManagerLimitDecision::approve()))->toThrow(SelfApprovalNotAllowed::class)
        ->and(fn () => DecideLimitIncreaseRecommendation::run($other->manager, $request, ManagerLimitDecision::reject(LimitIncreaseRejectionReason::UnstableSalary)))->toThrow(SelfApprovalNotAllowed::class)
        ->and($request->refresh()->status)->toBeInstanceOf(AwaitingBankManager::class)
        ->and(DecideLimitIncreaseRecommendation::run($other->secondManager, $request, ManagerLimitDecision::approve())->status)->toBeInstanceOf(Approved::class);
});

it('keeps the second approval to the bank\'s managers', function (): void {
    expect(fn () => DecideLimitIncreaseRecommendation::run($this->s->officer, $this->request, ManagerLimitDecision::approve()))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideApproval::run($this->s->officer, $this->approval, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideLimitIncreaseRecommendation::run(staffMember(BankRole::SystemAdmin, $this->s->bank), $this->request, ManagerLimitDecision::approve()))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideLimitIncreaseRecommendation::run(staffMember(BankRole::Manager), $this->request, ManagerLimitDecision::approve()))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => DecideLimitIncreaseRecommendation::run(staffMember(TayserRole::GeneralManager), $this->request, ManagerLimitDecision::approve()))->toThrow(AuthorizationException::class)
        ->and(fn () => ApproveLimitIncrease::run($this->s->officer, $this->request, Lyd::of('100')))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep))
        ->and(fn () => RejectLimitIncrease::run($this->s->officer, $this->request, LimitIncreaseRejectionReason::UnstableSalary))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep));
});

it('expires what the bank did not decide in 48 hours: a refusal for the store, an alert for the managers (B4-05, GS4-07)', function (): void {
    $this->travel(47)->hours();
    expect(ExpireLimitIncreaseRequests::run())->toBe(0);

    $this->travel(1)->hours();
    expect(ExpireLimitIncreaseRequests::run())->toBe(1)
        ->and(ExpireLimitIncreaseRequests::run())->toBe(0);

    $expired = $this->request->refresh();
    expect($expired->status)->toBeInstanceOf(Expired::class)
        ->and($expired->expired_stage)->toBe(LimitIncreaseStage::Bank)
        ->and($expired->next_allowed_at)->not->toBeNull()
        ->and($this->approval->refresh()->status)->toBe(ApprovalStatus::Expired)
        ->and(sms()->lastMessageTo($this->s->customerPhone()))->toContain('لم يرد مصرفك')
        ->and(fn () => DecideLimitIncreaseRecommendation::run($this->s->manager, $this->request, ManagerLimitDecision::approve()))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep))
        ->and(fn () => $this->s->requested())->toThrow(LimitIncreaseScenario::refused(Reason::RecentlyRejected));
    Notification::assertSentTo($this->s->manager, LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::BankOverdue);
    Notification::assertSentTo($this->s->seller, LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::Expired);
});

it('expires a request at the bank without a recommendation too', function (): void {
    $other = new LimitIncreaseScenario;
    $atBank = $other->atBank('100');
    $this->travel(48)->hours();

    expect(ExpireLimitIncreaseRequests::run())->toBe(2)
        ->and($atBank->refresh()->status)->toBeInstanceOf(Expired::class)
        ->and(ApprovalRequest::query()->pending()->count())->toBe(0);
});

it('returns the request to the officers when the recommender withdraws the approval, under the same deadline (M2)', function (): void {
    $deadline = $this->request->refresh()->bank_deadline_at;
    CancelApproval::run($this->s->officer, $this->approval);

    $returned = $this->request->refresh();
    expect($returned->status)->toBeInstanceOf(AtBank::class)
        ->and($returned->recommended_amount)->toBeNull()
        ->and($returned->recommended_by_id)->toBeNull()
        ->and($returned->bank_deadline_at?->equalTo($deadline))->toBeTrue()
        ->and(AuditEntry::query()->where('event', AuditEvent::LimitIncreaseRecommendationWithdrawn->value)->count())->toBe(1)
        ->and(fn () => DecideLimitIncreaseRecommendation::run($this->s->manager, $this->request, ManagerLimitDecision::approve()))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep))
        ->and(ApproveLimitIncrease::run($this->s->officer, $returned, Lyd::of('500'))->status)->toBeInstanceOf(PartiallyApproved::class);
});

it('closes the request as rejected by the bank when the manager rejects the recommendation from the approvals inbox (M2)', function (): void {
    $this->freezeSecond();
    DecideApproval::run($this->s->manager, $this->approval, ApprovalDecision::Reject, 'النسبة مرتفعة');

    $rejected = $this->request->refresh();
    expect($rejected->status)->toBeInstanceOf(Rejected::class)
        ->and($rejected->rejection_reason)->toBe(LimitIncreaseRejectionReason::Other)
        ->and($rejected->rejection_note)->toBe('النسبة مرتفعة')
        ->and($rejected->decided_by_id)->toBe($this->s->manager->id)
        ->and($rejected->next_allowed_at?->equalTo(now()->addDays(30)))->toBeTrue()
        ->and(sms()->lastMessageTo($this->s->customerPhone()))->toContain('رفض مصرفك')
        ->and(fn () => $this->s->requested())->toThrow(LimitIncreaseScenario::refused(Reason::RecentlyRejected));
    Notification::assertSentTo($this->s->seller, LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::Rejected);
});

it('refuses the manager\'s decision at the bank deadline itself and leaves it to the expiry (M1)', function (): void {
    $this->travelTo($this->request->refresh()->bank_deadline_at);

    expect(fn () => DecideLimitIncreaseRecommendation::run($this->s->manager, $this->request, ManagerLimitDecision::approve()))->toThrow(LimitIncreaseScenario::refused(Reason::DeadlinePassed))
        ->and(fn () => DecideApproval::run($this->s->manager, $this->approval, ApprovalDecision::Approve))->toThrow(LimitIncreaseScenario::refused(Reason::DeadlinePassed))
        ->and($this->s->customer->refresh()->limit_ratio_bps)->toBeNull()
        ->and(ExpireLimitIncreaseRequests::run())->toBe(1);
});
