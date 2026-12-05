<?php

declare(strict_types=1);

use App\Actions\Replacements\AcceptReplacementForInspection;
use App\Actions\Replacements\ConfirmReplacement;
use App\Actions\Replacements\HandOverReplacement;
use App\Actions\Replacements\RevealReplacementCode;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Replacements\InspectionMethod;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\AuditEntry;
use App\Models\JournalEntry;
use App\States\Replacements\ReplacementStatus\Replaced;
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
    $request = Replacements::request($this->owner, $this->customer, $this->branch, $this->phone);
    $this->ready = ConfirmReplacement::run($this->manager, AcceptReplacementForInspection::run($this->manager, $request, InspectionMethod::CustomerBrings));
    $this->code = RevealReplacementCode::run($this->customer, $this->ready);
});

it('shows the code to its customer only, while the replacement is ready', function (): void {
    expect($this->code)->toHaveLength(4)
        ->and(fn () => RevealReplacementCode::run(Orders::customer(), $this->ready))->toThrow(AuthorizationException::class);
});

it('hands the replacement over with the code: the piece leaves the stock, no ledger entry, the customer is texted', function (): void {
    $before = Orders::stock($this->phone, $this->branch);
    $journal = JournalEntry::query()->count();

    $replaced = HandOverReplacement::run($this->manager, $this->ready, $this->code);
    $after = Orders::stock($this->phone, $this->branch);

    expect($replaced->status)->toBeInstanceOf(Replaced::class)
        ->and($replaced->replaced_by_id)->toBe($this->manager->id)
        ->and($replaced->handover_code)->toBeNull()
        ->and($after->reserved)->toBe($before->reserved - 1)
        ->and($after->quantity)->toBe($before->quantity - 1)
        ->and(JournalEntry::query()->count())->toBe($journal)
        ->and(AuditEntry::query()->where('event', AuditEvent::ReplacementHandedOver->value)->count())->toBe(1)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('أقساطك مستمرة')
        ->and(fn () => HandOverReplacement::run($this->manager, $replaced, $this->code))->toThrow(ReplacementRefusal::class, 'transition_not_allowed');
});

it('counts wrong codes, keeps the attempt although refused, and locks for 15 minutes after 3', function (): void {
    $wrong = $this->code === '0000' ? '1111' : '0000';

    expect(fn () => HandOverReplacement::run($this->manager, $this->ready, $wrong))->toThrow(ReplacementRefusal::class, 'code_invalid')
        ->and($this->ready->refresh()->handover_attempts)->toBe(1)
        ->and(fn () => HandOverReplacement::run($this->manager, $this->ready, $wrong))->toThrow(ReplacementRefusal::class, 'code_invalid')
        ->and($this->ready->refresh()->handover_attempts)->toBe(2);
});

it('locks the code after the third wrong entry, then accepts the right one once the lock ends', function (): void {
    $wrong = $this->code === '0000' ? '1111' : '0000';

    foreach (range(1, 2) as $attempt) {
        rescue(fn () => HandOverReplacement::run($this->manager, $this->ready, $wrong), report: false);
    }

    expect(fn () => HandOverReplacement::run($this->manager, $this->ready, $wrong))->toThrow(ReplacementRefusal::class, 'code_locked')
        ->and(fn () => HandOverReplacement::run($this->manager, $this->ready, $this->code))->toThrow(ReplacementRefusal::class, 'code_locked')
        ->and($this->ready->refresh()->status)->toBeInstanceOf(ReplacementReady::class)
        ->and(AuditEntry::query()->where('event', AuditEvent::ReplacementCodeLocked->value)->count())->toBe(1);

    $this->travel(16)->minutes();
    expect(HandOverReplacement::run($this->manager, $this->ready, $this->code)->status)->toBeInstanceOf(Replaced::class);
});
