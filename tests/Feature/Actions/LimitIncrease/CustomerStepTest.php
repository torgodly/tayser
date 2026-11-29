<?php

declare(strict_types=1);

use App\Actions\LimitIncrease\ConsentToLimitIncrease;
use App\Actions\LimitIncrease\DeclineLimitIncrease;
use App\Actions\LimitIncrease\ExpireLimitIncreaseRequests;
use App\Actions\LimitIncrease\RemindLimitIncreaseCustomer;
use App\Actions\LimitIncrease\RemindPendingLimitIncreaseCustomers;
use App\Actions\LimitIncrease\WithdrawLimitIncreaseRequest;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason as Reason;
use App\Enums\LimitIncrease\LimitIncreaseStage;
use App\Models\AuditEntry;
use App\Models\Branch;
use App\Models\Customer;
use App\Notifications\LimitIncrease\LimitIncreaseNotification;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\CustomerRejected;
use App\States\LimitIncrease\Expired;
use App\States\LimitIncrease\Withdrawn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\LimitIncreaseScenario;

beforeEach(function (): void {
    Notification::fake();
    $this->s = new LimitIncreaseScenario;
    $this->request = $this->s->requested();
});

it('sends the request to the bank once the customer consents, with 48 hours to decide (GS4-04)', function (): void {
    $this->travel(5)->hours();
    $this->freezeSecond();

    $atBank = ConsentToLimitIncrease::run($this->s->customer, $this->request);

    expect($atBank->status)->toBeInstanceOf(AtBank::class)
        ->and($atBank->customer_responded_at?->equalTo(now()))->toBeTrue()
        ->and($atBank->bank_deadline_at?->equalTo(now()->addHours(48)))->toBeTrue()
        ->and($atBank->reachedBank())->toBeTrue()
        ->and(AuditEntry::query()->where('event', AuditEvent::LimitIncreaseConsented->value)->sole()->organization_id)->toBe($this->s->bank->id);
    Notification::assertSentTo([$this->s->officer, $this->s->manager], LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::ArrivedAtBank);
    Notification::assertNotSentTo(staffMember(BankRole::CollectionOfficer, $this->s->bank), LimitIncreaseNotification::class);
});

it('closes the request when the customer declines; the store is told and the bank never sees it (MW-8.3)', function (): void {
    $declined = DeclineLimitIncrease::run($this->s->customer, $this->request);

    expect($declined->status)->toBeInstanceOf(CustomerRejected::class)
        ->and($declined->closed_at)->not->toBeNull()
        ->and($declined->reachedBank())->toBeFalse()
        ->and($declined->next_allowed_at)->toBeNull();
    Notification::assertSentTo([$this->s->seller, $this->s->owner], LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::CustomerDeclined);
    Notification::assertNothingSentTo($this->s->officer);
});

it('lets only the request\'s own customer answer, once, and only within 48 hours', function (): void {
    $stranger = Customer::factory()->active($this->s->bank)->create();

    expect(fn () => ConsentToLimitIncrease::run($stranger, $this->request))->toThrow(AuthorizationException::class)
        ->and(fn () => DeclineLimitIncrease::run($stranger, $this->request))->toThrow(AuthorizationException::class);

    $this->travel(48)->hours();
    expect(fn () => ConsentToLimitIncrease::run($this->s->customer, $this->request))->toThrow(LimitIncreaseScenario::refused(Reason::DeadlinePassed));

    $this->travel(-1)->hours();
    ConsentToLimitIncrease::run($this->s->customer, $this->request);
    expect(fn () => DeclineLimitIncrease::run($this->s->customer, $this->request))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep));
});

it('lets the store withdraw before the customer answers: the customer is told (MW-8.2 «سحب الطلب»)', function (): void {
    $withdrawn = WithdrawLimitIncreaseRequest::run($this->s->seller, $this->request);

    expect($withdrawn->status)->toBeInstanceOf(Withdrawn::class)
        ->and(sms()->lastMessageTo($this->s->customerPhone()))->toContain('سحب')
        ->and(AuditEntry::query()->where('event', AuditEvent::LimitIncreaseWithdrawn->value)->sole()->causer_id)->toBe($this->s->seller->id)
        ->and(fn () => ConsentToLimitIncrease::run($this->s->customer, $withdrawn))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep));
});

it('has no store action once the bank holds the request (MW-8.2 «عند المصرف»)', function (): void {
    ConsentToLimitIncrease::run($this->s->customer, $this->request);

    expect(fn () => WithdrawLimitIncreaseRequest::run($this->s->seller, $this->request))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep))
        ->and(fn () => RemindLimitIncreaseCustomer::run($this->s->seller, $this->request))->toThrow(LimitIncreaseScenario::refused(Reason::WrongStep));
});

it('reminds the customer at most once every 12 hours, counting the first text (MW-8.2 «تذكير»)', function (): void {
    expect(fn () => RemindLimitIncreaseCustomer::run($this->s->seller, $this->request))->toThrow(LimitIncreaseScenario::refused(Reason::ReminderTooSoon));

    $this->travel(12)->hours();
    $reminded = RemindLimitIncreaseCustomer::run($this->s->seller, $this->request);

    expect($reminded->reminder_count)->toBe(1)
        ->and(sms()->sent())->toHaveCount(2)
        ->and(sms()->lastMessageTo($this->s->customerPhone()))->toContain('تذكير')
        ->and(fn () => RemindLimitIncreaseCustomer::run($this->s->owner, $this->request))->toThrow(LimitIncreaseScenario::refused(Reason::ReminderTooSoon));
});

it('keeps follow-up to the store\'s staff, branch-bound staff at their own branch', function (): void {
    $otherBranchSeller = staffMember(MerchantRole::Seller, branch: Branch::factory()->for($this->s->merchant)->create());

    expect(fn () => WithdrawLimitIncreaseRequest::run($otherBranchSeller, $this->request))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => WithdrawLimitIncreaseRequest::run(staffMember(MerchantRole::Owner), $this->request))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => RemindLimitIncreaseCustomer::run(staffMember(TayserRole::GeneralManager), $this->request))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->not->toBe(404))
        ->and(fn () => WithdrawLimitIncreaseRequest::run($this->s->officer, $this->request))->toThrow(AuthorizationException::class)
        ->and(WithdrawLimitIncreaseRequest::run($this->s->owner, $this->request)->status)->toBeInstanceOf(Withdrawn::class);
});

it('texts unanswered customers every 12 hours while their 48 hours run, idempotently', function (): void {
    expect(RemindPendingLimitIncreaseCustomers::run())->toBe(0);

    $this->travel(12)->hours();
    expect(RemindPendingLimitIncreaseCustomers::run())->toBe(1)
        ->and(RemindPendingLimitIncreaseCustomers::run())->toBe(0);

    $this->travel(11)->hours();
    expect(RemindPendingLimitIncreaseCustomers::run())->toBe(0);

    $this->travel(1)->hours();
    expect(RemindPendingLimitIncreaseCustomers::run())->toBe(1)
        ->and($this->request->refresh()->reminder_count)->toBe(2);

    $this->travel(25)->hours();
    expect(RemindPendingLimitIncreaseCustomers::run())->toBe(0);

    $this->artisan('limit-increase:remind-customers')->expectsOutputToContain('Reminded 0')->assertSuccessful();
});

it('expires a request the customer left unanswered for 48 hours; the store may send again (MW-8.2 «انتهت المهلة»)', function (): void {
    $this->travel(47)->hours();
    expect(ExpireLimitIncreaseRequests::run())->toBe(0);

    $this->travel(1)->hours();
    expect(ExpireLimitIncreaseRequests::run())->toBe(1)
        ->and(ExpireLimitIncreaseRequests::run())->toBe(0);

    $expired = $this->request->refresh();
    expect($expired->status)->toBeInstanceOf(Expired::class)
        ->and($expired->expired_stage)->toBe(LimitIncreaseStage::Customer)
        ->and($expired->next_allowed_at)->toBeNull()
        ->and($this->s->requested()->status->getValue())->toBe('awaiting_customer');
    Notification::assertSentTo($this->s->seller, LimitIncreaseNotification::class, fn ($n) => $n->alert === LimitIncreaseAlert::Expired);

    $this->artisan('limit-increase:expire')->expectsOutputToContain('Expired 0')->assertSuccessful();
});
