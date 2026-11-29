<?php

declare(strict_types=1);

use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Data\LimitIncrease\LimitIncreaseSubmission;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason as Reason;
use App\Enums\Organizations\BankLimitPolicy;
use App\Enums\Organizations\BankStatus;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\AuditEntry;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\User;
use App\States\LimitIncrease\AwaitingCustomer;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\FakeLimitSource;
use Tests\Support\LimitIncreaseScenario;

beforeEach(function (): void {
    $this->travelTo(now('Africa/Tripoli')->setDate(2026, 11, 28)->setTime(10, 0)->utc());
    $this->s = new LimitIncreaseScenario;
});

it('sends a request to the customer first, with a 48-hour deadline and nothing at the bank (MW-8.1, GS4-04)', function (): void {
    $request = $this->s->requested();

    expect($request->status)->toBeInstanceOf(AwaitingCustomer::class)
        ->and($request->reference)->toBe(sprintf('LR-2026-%04d', $request->id))
        ->and($request->requested_amount)->toBe(750_000)
        ->and($request->merchant_id)->toBe($this->s->merchant->id)
        ->and($request->branch_id)->toBe($this->s->branch->id)
        ->and($request->bank_id)->toBe($this->s->bank->id)
        ->and($request->requested_by_id)->toBe($this->s->seller->id)
        ->and($request->customer_deadline_at->equalTo(now()->addHours(48)))->toBeTrue()
        ->and($request->bank_deadline_at)->toBeNull()
        ->and($request->reachedBank())->toBeFalse()
        ->and(sms()->lastMessageTo($this->s->customerPhone()))->toContain('الريادة للإلكترونيات')->toContain('750.00 د.ل')->toContain('48 ساعة')
        ->and(AuditEntry::query()->where('event', AuditEvent::LimitIncreaseRequested->value)->sole()->organization_id)->toBe($this->s->merchant->id)
        ->and($this->s->customer->refresh()->limit_ratio_bps)->toBeNull();
});

it('keeps the linked over-limit cart and its original shortfall for MW-9.2', function (): void {
    $cart = FakeLimitSource::cart($this->s->merchant->id, $this->s->customer);

    $request = RequestLimitIncrease::run($this->s->seller, new LimitIncreaseSubmission($this->s->customer, Lyd::of('58'), LimitIncreaseReason::InstallmentAboveAvailable, source: $cart, shortfall: Lyd::of('58')));

    expect($request->source?->is($cart))->toBeTrue()
        ->and($request->shortfall_amount)->toBe(58_000);
});

it('refuses a cart of another store or another customer', function (): void {
    $otherStore = FakeLimitSource::cart(Merchant::factory()->create()->id, $this->s->customer);
    $otherCustomer = FakeLimitSource::cart($this->s->merchant->id, Customer::factory()->active($this->s->bank)->create());

    foreach ([$otherStore, $otherCustomer] as $cart) {
        expect(fn () => RequestLimitIncrease::run($this->s->seller, new LimitIncreaseSubmission($this->s->customer, Lyd::of('58'), LimitIncreaseReason::InstallmentAboveAvailable, source: $cart)))
            ->toThrow(LimitIncreaseScenario::refused(Reason::SourceMismatch));
    }
});

it('needs a short text for «سبب آخر» and keeps it only there', function (): void {
    expect(fn () => RequestLimitIncrease::run($this->s->seller, $this->s->submission(reason: LimitIncreaseReason::Other, note: '  ')))
        ->toThrow(LimitIncreaseScenario::refused(Reason::NoteRequired));

    $other = RequestLimitIncrease::run($this->s->seller, $this->s->submission(reason: LimitIncreaseReason::Other, note: ' زبون دائم '));
    expect($other->reason_note)->toBe('زبون دائم');
});

it('drops a note given with a listed reason', function (): void {
    $request = RequestLimitIncrease::run($this->s->seller, $this->s->submission(reason: LimitIncreaseReason::MultipleItems, note: 'ignored'));

    expect($request->reason_note)->toBeNull();
});

it('refuses zero, negative, off-grid and absurd amounts', function (string $amount): void {
    expect(fn () => $this->s->requested($amount))->toThrow(LimitIncreaseScenario::refused(Reason::InvalidAmount));
})->with(['0', '-50', '10.005', '100001']);

it('refuses a customer who may not buy, with one generic reason (MW-8.3 «الزبون غير مؤهل»)', function (Closure $makeIneligible): void {
    $makeIneligible($this->s->customer, $this->s->customer->bank);

    expect(fn () => $this->s->requested())->toThrow(LimitIncreaseScenario::refused(Reason::CustomerNotEligible))
        ->and(LimitIncreaseRequest::query()->count())->toBe(0)
        ->and(sms()->sent())->toBeEmpty();
})->with([
    'suspended' => fn (Customer $c) => $c->forceFill(['status' => 'suspended'])->save(),
    'frozen' => fn (Customer $c) => $c->forceFill(['status' => 'frozen'])->save(),
    'not activated' => fn (Customer $c) => $c->forceFill(['status' => 'pending_activation'])->save(),
    'salary moved' => fn (Customer $c) => $c->forceFill(['salary_transferred_at' => now()])->save(),
    'purchases blocked' => fn (Customer $c) => $c->forceFill(['purchase_blocked_reason' => 'three_failures'])->save(),
    'no bank salary' => fn (Customer $c) => $c->forceFill(['bank_salary_amount' => null])->save(),
    'bank suspended' => fn (Customer $c, $bank) => $bank->forceFill(['status' => BankStatus::Suspended])->save(),
    'bank without a limit' => fn (Customer $c, $bank) => $bank->forceFill(['limit_policy' => BankLimitPolicy::None])->save(),
]);

it('allows one open request per store and customer, pointing at the existing one (MW-8.3)', function (): void {
    $open = $this->s->requested();

    expect(fn () => $this->s->requested('100', $this->s->owner))
        ->toThrow(fn (LimitIncreaseRefused $refused) => expect($refused->reason)->toBe(Reason::RequestAlreadyOpen)->and($refused->existingRequestPublicId)->toBe($open->public_id));

    $otherStore = staffMember(MerchantRole::Seller, Merchant::factory()->create());
    expect(RequestLimitIncrease::run($otherStore, $this->s->submission())->merchant_id)->not->toBe($this->s->merchant->id);
});

it('blocks the same store for 30 days after the bank rejected, then allows it again (GS4-07)', function (): void {
    LimitIncreaseRequest::factory()->rejected($this->s->officer)->create([
        'merchant_id' => $this->s->merchant->id, 'customer_id' => $this->s->customer->id, 'bank_id' => $this->s->bank->id,
    ]);

    expect(fn () => $this->s->requested())->toThrow(fn (LimitIncreaseRefused $refused) => expect($refused->reason)->toBe(Reason::RecentlyRejected)
        ->and($refused->availableAt?->equalTo(now()->addDays(30)))->toBeTrue()
        ->and($refused->userMessage())->toContain('2026-12-28'));

    $this->travelTo(now()->addDays(30)->addMinute());
    expect($this->s->requested()->status)->toBeInstanceOf(AwaitingCustomer::class);
});

it('lets a store send again at once after the customer declined, expired or the store withdrew', function (string $state): void {
    LimitIncreaseRequest::factory()->{$state}()->create([
        'merchant_id' => $this->s->merchant->id, 'customer_id' => $this->s->customer->id, 'bank_id' => $this->s->bank->id,
    ]);

    expect($this->s->requested()->status)->toBeInstanceOf(AwaitingCustomer::class);
})->with(['expiredWithCustomer', 'withdrawn']);

it('lets only the store\'s active selling staff ask', function (User $actor): void {
    expect(fn () => RequestLimitIncrease::run($actor, $this->s->submission()))->toThrow(AuthorizationException::class);
})->with([
    'bank officer' => fn () => staffMember(BankRole::ActivationOfficer),
    'bank manager' => fn () => staffMember(BankRole::Manager),
    'Tayser' => fn () => staffMember(TayserRole::GeneralManager),
    'suspended seller' => fn () => User::factory()->withRole(MerchantRole::Seller)->suspended()->create(),
]);

it('lets the owner ask without a branch', function (): void {
    expect($this->s->requested(by: $this->s->owner)->branch_id)->toBeNull();
});
