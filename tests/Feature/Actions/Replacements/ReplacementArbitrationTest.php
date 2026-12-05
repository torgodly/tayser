<?php

declare(strict_types=1);

use App\Actions\Replacements\AcceptReplacementForInspection;
use App\Actions\Replacements\AddDisputeEvidence;
use App\Actions\Replacements\ArbitrateReplacement;
use App\Actions\Replacements\DisputeReplacementRejection;
use App\Actions\Replacements\EscalateOverdueReplacements;
use App\Actions\Replacements\RejectReplacement;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Replacements\ArbitrationDecision;
use App\Enums\Replacements\EscalationReason;
use App\Enums\Replacements\InspectionMethod;
use App\Enums\Replacements\ReplacementNotice;
use App\Enums\Replacements\ReplacementRejectionReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\AuditEntry;
use App\Models\ReplacementRequest;
use App\Notifications\Replacements\ReplacementNotification;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Disputed;
use App\States\Replacements\ReplacementStatus\Escalated;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\States\Replacements\ReplacementStatus\Rejected;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Orders;
use Tests\Support\Replacements;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->support = staffMember(TayserRole::Support);
    $this->customer = Orders::customer();
    $this->request = Replacements::request($this->owner, $this->customer, $this->branch, Orders::phone($this->branch));
});

it('escalates requests unanswered after 2 business days to Tayser once, telling the store and the customer', function (): void {
    expect(EscalateOverdueReplacements::run())->toBe(0);

    $this->travelTo($this->request->respond_by->copy()->addMinute());
    expect(EscalateOverdueReplacements::run())->toBe(1)->and(EscalateOverdueReplacements::run())->toBe(0);

    $escalated = $this->request->refresh();
    expect($escalated->status)->toBeInstanceOf(Escalated::class)
        ->and($escalated->escalation_reason)->toBe(EscalationReason::NoResponse)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('دعم تيسير شوب')
        ->and(AuditEntry::query()->where('event', AuditEvent::ReplacementEscalated->value)->sole()->causer_id)->toBeNull()
        ->and(fn () => AcceptReplacementForInspection::run($this->manager, $escalated, InspectionMethod::CustomerBrings))->toThrow(ReplacementRefusal::class, 'transition_not_allowed');
    Notification::assertSentTo($this->manager, ReplacementNotification::class, fn (ReplacementNotification $n): bool => $n->notice === ReplacementNotice::Escalated);

    $ruled = ArbitrateReplacement::run($this->support, $escalated, ArbitrationDecision::Replace);
    expect($ruled->status)->toBeInstanceOf(AcceptedForInspection::class)->and($ruled->replace_by)->not->toBeNull()
        ->and(fn () => RejectReplacement::run($this->manager, $ruled, ReplacementRejectionReason::NoDefectFound))->toThrow(ReplacementRefusal::class, 'rejection_not_allowed');
});

it('lets the customer dispute a rejection within 48 hours; the store adds inspection photos; Tayser upholds it', function (): void {
    $rejected = RejectReplacement::run($this->manager, $this->request, ReplacementRejectionReason::NoDefectFound);

    expect(fn () => DisputeReplacementRejection::run(Orders::customer(), $rejected))->toThrow(AuthorizationException::class);

    $disputed = DisputeReplacementRejection::run($this->customer, $rejected, 'العيب ظاهر في الصور.');
    expect($disputed->status)->toBeInstanceOf(Disputed::class)->and($disputed->closed_at)->toBeNull();
    Notification::assertSentTo($this->owner, ReplacementNotification::class, fn (ReplacementNotification $n): bool => $n->notice === ReplacementNotice::Disputed);

    AddDisputeEvidence::run($this->manager, $disputed, Replacements::photos(2));
    expect($disputed->refresh()->getMedia(ReplacementRequest::INSPECTION_PHOTOS))->toHaveCount(2)
        ->and(fn () => ArbitrateReplacement::run($this->manager, $disputed, ArbitrationDecision::Replace))->toThrow(AuthorizationException::class)
        ->and(fn () => ArbitrateReplacement::run(staffMember(TayserRole::Content), $disputed, ArbitrationDecision::Replace))->toThrow(AuthorizationException::class);

    $upheld = ArbitrateReplacement::run($this->support, $disputed, ArbitrationDecision::UpholdRejection, 'لا عيب صناعة.');
    expect($upheld->status)->toBeInstanceOf(Rejected::class)->and($upheld->closed_at)->not->toBeNull()
        ->and(fn () => DisputeReplacementRejection::run($this->customer, $upheld))->toThrow(ReplacementRefusal::class, 'not_disputable');
});

it('sends a disputed request back to inspection when Tayser rules for a replacement', function (): void {
    $disputed = DisputeReplacementRejection::run($this->customer, RejectReplacement::run($this->manager, $this->request, ReplacementRejectionReason::NoDefectFound));

    $ruled = ArbitrateReplacement::run($this->support, $disputed, ArbitrationDecision::Replace, 'العيب مؤكد.');

    expect($ruled->status)->toBeInstanceOf(Inspecting::class)
        ->and($ruled->arbitration_decision)->toBe(ArbitrationDecision::Replace)
        ->and($ruled->replace_by?->isAfter(now()->addDays(2)))->toBeTrue();
});

it('refuses a dispute after 48 hours and on a referral to the agent warranty', function (): void {
    $rejected = RejectReplacement::run($this->manager, $this->request, ReplacementRejectionReason::NoDefectFound);
    $this->travel(49)->hours();

    expect(fn () => DisputeReplacementRejection::run($this->customer, $rejected))->toThrow(ReplacementRefusal::class, 'dispute_window_closed');

    $late = Replacements::request($this->owner, $this->customer, $this->branch, Orders::headphones($this->branch), daysAgo: 12);
    $referred = RejectReplacement::run($this->manager, $late, ReplacementRejectionReason::AgentWarranty);
    expect(fn () => DisputeReplacementRejection::run($this->customer, $referred))->toThrow(ReplacementRefusal::class, 'not_disputable');
});
