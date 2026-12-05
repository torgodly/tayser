<?php

declare(strict_types=1);

use App\Actions\Replacements\AcceptReplacementForInspection;
use App\Actions\Replacements\ConfirmReplacement;
use App\Actions\Replacements\MarkNoReplacement;
use App\Actions\Replacements\MarkReplacementReceived;
use App\Actions\Replacements\RejectReplacement;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Replacements\InspectionMethod;
use App\Enums\Replacements\ReplacementRejectionReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\AuditEntry;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\ReplacementRequest;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\States\Replacements\ReplacementStatus\NoReplacement;
use App\States\Replacements\ReplacementStatus\Rejected;
use App\States\Replacements\ReplacementStatus\ReplacementReady;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Orders;
use Tests\Support\Replacements;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->customer = Orders::customer();
    $this->request = Replacements::request($this->owner, $this->customer, $this->branch, $this->phone);
});

it('accepts for inspection with the method, texts the customer and audits; the inspection clock starts on arrival', function (): void {
    $accepted = AcceptReplacementForInspection::run($this->manager, $this->request, InspectionMethod::CustomerBrings);

    expect($accepted->status)->toBeInstanceOf(AcceptedForInspection::class)
        ->and($accepted->inspection_method)->toBe(InspectionMethod::CustomerBrings)
        ->and($accepted->goodwill)->toBeFalse()
        ->and($accepted->accepted_by_id)->toBe($this->manager->id)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('فرع قرجي')
        ->and(AuditEntry::query()->where('event', AuditEvent::ReplacementAcceptedForInspection->value)->count())->toBe(1);

    $received = MarkReplacementReceived::run($this->manager, $accepted);
    expect($received->status)->toBeInstanceOf(Inspecting::class)
        ->and($received->received_at)->not->toBeNull()
        ->and($received->inspection_by?->isAfter(now()->addDay()))->toBeTrue();
});

it('accepts an out-of-window request as goodwill, and only out of the window refers it to the agent warranty', function (): void {
    expect(fn () => RejectReplacement::run($this->manager, $this->request, ReplacementRejectionReason::AgentWarranty))->toThrow(ReplacementRefusal::class, 'reason_not_allowed');

    $late = Replacements::request($this->owner, $this->customer, $this->branch, Orders::headphones($this->branch), daysAgo: 12);
    $goodwill = AcceptReplacementForInspection::run($this->manager, $late, InspectionMethod::StoreDriverCollects);
    expect($goodwill->goodwill)->toBeTrue();

    $other = Replacements::request($this->owner, $this->customer, $this->branch, Orders::product($this->branch, 'تلفزيون TCL 55', 3_600_000, 3_450_000, 3), daysAgo: 10);
    $referred = RejectReplacement::run($this->manager, $other, ReplacementRejectionReason::AgentWarranty);
    expect($referred->status)->toBeInstanceOf(Rejected::class)->and($referred->dispute_by)->toBeNull();
});

it('refuses answering after the 2 business days, from another branch (404) and for a seller', function (): void {
    $this->request->forceFill(['respond_by' => now()->subMinute()])->save();
    expect(fn () => AcceptReplacementForInspection::run($this->manager, $this->request, InspectionMethod::CustomerBrings))->toThrow(ReplacementRefusal::class, 'deadline_passed');

    $elsewhere = staffMember(MerchantRole::BranchManager, branch: Branch::factory()->for($this->branch->merchant)->create());
    expect(fn () => MarkReplacementReceived::run($elsewhere, $this->request))->toThrow(AuthorizationException::class)
        ->and(fn () => MarkReplacementReceived::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->request))->toThrow(AuthorizationException::class);
});

it('rejects with a reason: a note for «other», inspection photos after an inspection, a 48-hour dispute window', function (): void {
    expect(fn () => RejectReplacement::run($this->manager, $this->request, ReplacementRejectionReason::Other, 'لا'))->toThrow(ReplacementRefusal::class, 'note_required');

    $inspecting = MarkReplacementReceived::run($this->manager, AcceptReplacementForInspection::run($this->manager, $this->request, InspectionMethod::CustomerBrings));
    expect(fn () => RejectReplacement::run($this->manager, $inspecting, ReplacementRejectionReason::MisuseDamage, 'كسر بسبب سقوط'))->toThrow(ReplacementRefusal::class, 'inspection_photos_required');

    $rejected = RejectReplacement::run($this->manager, $inspecting, ReplacementRejectionReason::MisuseDamage, 'كسر بسبب سقوط', Replacements::photos(2));

    expect($rejected->status)->toBeInstanceOf(Rejected::class)
        ->and($rejected->rejection_note)->toBe('كسر بسبب سقوط')
        ->and($rejected->getMedia(ReplacementRequest::INSPECTION_PHOTOS))->toHaveCount(2)
        ->and($rejected->dispute_by?->equalTo($rejected->decided_at?->copy()->addHours(48)))->toBeTrue()
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('48 ساعة')
        ->and(fn () => AcceptReplacementForInspection::run($this->manager, $rejected, InspectionMethod::CustomerBrings))->toThrow(ReplacementRefusal::class, 'transition_not_allowed');
});

it('confirms the replacement: reserves one piece at the branch and issues the handover code', function (): void {
    $accepted = AcceptReplacementForInspection::run($this->manager, $this->request, InspectionMethod::CustomerBrings);
    $reservedBefore = Orders::stock($this->phone, $this->branch)->reserved;

    $ready = ConfirmReplacement::run($this->manager, $accepted);

    expect($ready->status)->toBeInstanceOf(ReplacementReady::class)
        ->and($ready->replacement_branch_id)->toBe($this->branch->id)
        ->and($ready->received_at)->not->toBeNull()
        ->and($ready->handover_code)->toHaveLength(4)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe($reservedBefore + 1)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('برمز الاستلام')
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->not->toContain((string) $ready->handover_code);
});

it('reserves from another branch, refuses an empty or foreign branch, and orders from the supplier when none has it', function (): void {
    $accepted = AcceptReplacementForInspection::run($this->manager, $this->request, InspectionMethod::CustomerBrings);
    Orders::stock($this->phone, $this->branch)->forceFill(['quantity' => Orders::stock($this->phone, $this->branch)->reserved])->save();

    expect(fn () => ConfirmReplacement::run($this->manager, $accepted))->toThrow(ReplacementRefusal::class, 'no_replacement_in_branch')
        ->and(fn () => ConfirmReplacement::run($this->manager, $accepted, Orders::branch()))->toThrow(ReplacementRefusal::class, 'branch_not_eligible');

    $supplier = MarkNoReplacement::run($this->manager, $accepted);
    expect($supplier->status)->toBeInstanceOf(NoReplacement::class)->and($supplier->supplier_ordered_at)->not->toBeNull();

    $dahra = Branch::factory()->for($this->branch->merchant)->create(['name' => 'فرع الظهرة']);
    BranchStock::factory()->for($this->phone, 'variant')->for($dahra)->create(['quantity' => 1]);
    $ready = ConfirmReplacement::run($this->owner, $supplier, $dahra);
    expect($ready->replacement_branch_id)->toBe($dahra->id)->and(Orders::stock($this->phone, $dahra)->reserved)->toBe(1);
});
