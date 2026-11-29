<?php

declare(strict_types=1);

use App\Actions\LimitIncrease\ApproveLimitIncrease;
use App\Actions\LimitIncrease\ConsentToLimitIncrease;
use App\Actions\LimitIncrease\ListMerchantLimitIncreaseRequests;
use App\Actions\LimitIncrease\RecommendLimitIncrease;
use App\Actions\LimitIncrease\RejectLimitIncrease;
use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Actions\LimitIncrease\ShowMerchantLimitIncreaseRequest;
use App\Actions\LimitIncrease\SummarizeMerchantLimitIncreaseRequests;
use App\Data\LimitIncrease\LimitIncreaseListCriteria;
use App\Data\LimitIncrease\LimitIncreaseSubmission;
use App\Data\LimitIncrease\MerchantLimitIncreaseView;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeLimitSource;
use Tests\Support\LimitIncreaseScenario;

beforeEach(function (): void {
    Notification::fake();
    $this->s = new LimitIncreaseScenario;
    $this->customerOf = fn (): Customer => Customer::factory()->active($this->s->bank, 3_000_000)->create();
    $this->ask = fn (string $increase = '750'): LimitIncreaseRequest => RequestLimitIncrease::run($this->s->seller, $this->s->submission($increase, ($this->customerOf)()));
});

it('shows an empty list and zero KPIs before the first request (MW-8.0 «فاضية»)', function (): void {
    expect(ListMerchantLimitIncreaseRequests::run($this->s->seller)->total())->toBe(0)
        ->and(array_sum(SummarizeMerchantLimitIncreaseRequests::run($this->s->owner)->toArray()))->toBe(0);
});

it('lists open requests the store can act on first, then those at the bank, then closed ones (MW-8.0)', function (): void {
    $atBank = ConsentToLimitIncrease::run(Customer::query()->findOrFail(($this->ask)()->customer_id), LimitIncreaseRequest::query()->latest('id')->firstOrFail());
    $waitingCustomer = ($this->ask)();
    $rejected = RejectLimitIncrease::run($this->s->officer, ConsentToLimitIncrease::run(Customer::query()->findOrFail(($this->ask)()->customer_id), LimitIncreaseRequest::query()->latest('id')->firstOrFail()), LimitIncreaseRejectionReason::UnstableSalary);
    $manager = ($this->ask)('750');
    RecommendLimitIncrease::run($this->s->officer, ConsentToLimitIncrease::run($manager->customer, $manager), Lyd::of('750'), 'Large');

    $ids = collect(ListMerchantLimitIncreaseRequests::run($this->s->seller)->items())->map(fn (MerchantLimitIncreaseView $view) => $view->request->id)->all();

    expect($ids)->toBe([$waitingCustomer->id, $manager->id, $atBank->id, $rejected->id])
        ->and(ListMerchantLimitIncreaseRequests::run($this->s->seller, new LimitIncreaseListCriteria(open: false))->total())->toBe(1)
        ->and(ListMerchantLimitIncreaseRequests::run($this->s->seller, new LimitIncreaseListCriteria(open: true))->total())->toBe(3)
        ->and(ListMerchantLimitIncreaseRequests::run($this->s->seller, new LimitIncreaseListCriteria(status: 'at_bank'))->total())->toBe(1)
        ->and(ListMerchantLimitIncreaseRequests::run($this->s->seller, new LimitIncreaseListCriteria(search: strtolower($rejected->reference)))->total())->toBe(1);
});

it('counts the KPIs: open, waiting for the customer, at the bank (of which the manager) and closed in 60 days', function (): void {
    ($this->ask)();
    $atBank = ($this->ask)('750');
    RecommendLimitIncrease::run($this->s->officer, ConsentToLimitIncrease::run($atBank->customer, $atBank), Lyd::of('750'), 'Large');
    $approved = ($this->ask)('300');
    ApproveLimitIncrease::run($this->s->officer, ConsentToLimitIncrease::run($approved->customer, $approved), Lyd::of('300'));
    LimitIncreaseRequest::factory()->rejected($this->s->officer)->create(['merchant_id' => $this->s->merchant->id, 'closed_at' => now()->subDays(61)]);

    expect(SummarizeMerchantLimitIncreaseRequests::run($this->s->owner)->toArray())->toMatchArray([
        'open' => 2, 'awaiting_customer' => 1, 'at_bank' => 1, 'awaiting_bank_manager' => 1, 'approved' => 1, 'rejected' => 0, 'closed' => 1,
    ]);
});

it('shows branch-bound staff their own branch only, and the owner every branch', function (): void {
    ($this->ask)();
    $elsewhere = staffMember(MerchantRole::BranchManager, branch: Branch::factory()->for($this->s->merchant)->create());

    expect(ListMerchantLimitIncreaseRequests::run($elsewhere)->total())->toBe(0)
        ->and(SummarizeMerchantLimitIncreaseRequests::run($elsewhere)->open())->toBe(0)
        ->and(ListMerchantLimitIncreaseRequests::run($this->s->owner)->total())->toBe(1)
        ->and(fn () => ShowMerchantLimitIncreaseRequest::run($elsewhere, LimitIncreaseRequest::query()->firstOrFail()))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('never shows the store the customer\'s limit, ratio or salary, and gives a generic outcome (MW8, MW-8.3)', function (): void {
    $cart = FakeLimitSource::cart($this->s->merchant->id, $this->s->customer);
    $request = RequestLimitIncrease::run($this->s->seller, new LimitIncreaseSubmission($this->s->customer, Lyd::of('750'), LimitIncreaseReason::InstallmentAboveAvailable, source: $cart, shortfall: Lyd::of('58')));
    RejectLimitIncrease::run($this->s->officer, ConsentToLimitIncrease::run($this->s->customer, $request), LimitIncreaseRejectionReason::LateRepayments);

    $view = ShowMerchantLimitIncreaseRequest::run($this->s->seller, $request->refresh())->toArray();
    $flat = json_encode($view, JSON_UNESCAPED_UNICODE);

    expect($view)->toMatchArray([
        'status' => 'rejected', 'requested_amount' => 750_000, 'shortfall_amount' => 58_000, 'source_reference' => 'TS-10482',
        'outcome' => 'bank_declined', 'customer_deadline_at' => null, 'next_reminder_at' => null,
    ])
        ->and($view['next_allowed_at'])->not->toBeNull()
        ->and($view['customer']['phone'])->not->toBe($this->s->customerPhone())
        ->and(array_column($view['timeline'], 'step'))->toBe(['requested', 'customer_consented', 'bank_rejected'])
        ->and(array_column($view['timeline'], 'state'))->toBe(['done', 'done', 'done'])
        ->and($flat)->not->toContain('ratio')->not->toContain('salary')->not->toContain('available_amount')->not->toContain('limit_')
        ->not->toContain('late_repayments')->not->toContain(LimitIncreaseRejectionReason::LateRepayments->label());
});

it('shows the store one generic bank step, never the officer\'s recommendation to the manager', function (): void {
    $request = $this->s->atBank('750');
    RecommendLimitIncrease::run($this->s->officer, $request, Lyd::of('750'), 'Steady salary');

    $view = ShowMerchantLimitIncreaseRequest::run($this->s->seller, $request->refresh())->toArray();

    expect(array_column($view['timeline'], 'step'))->toBe(['requested', 'customer_consented', 'bank_decision'])
        ->and(array_column($view['timeline'], 'state'))->toBe(['done', 'done', 'current'])
        ->and(json_encode($view, JSON_UNESCAPED_UNICODE))->not->toContain('recommend')->not->toContain('Steady salary');
});

it('shows the next reminder time and the current step while the customer decides', function (): void {
    $request = $this->s->requested();
    $view = ShowMerchantLimitIncreaseRequest::run($this->s->seller, $request)->toArray();

    expect($view['next_reminder_at'])->toBe($request->created_at->addHours(12)->toIso8601String())
        ->and(array_column($view['timeline'], 'state'))->toBe(['done', 'current', 'upcoming']);
});

it('keeps the store\'s list to its selling staff', function (): void {
    expect(fn () => ListMerchantLimitIncreaseRequests::run($this->s->officer))->toThrow(AuthorizationException::class)
        ->and(fn () => SummarizeMerchantLimitIncreaseRequests::run(staffMember(TayserRole::GeneralManager)))->toThrow(AuthorizationException::class)
        ->and(fn () => ShowMerchantLimitIncreaseRequest::run(staffMember(MerchantRole::Owner), $this->s->requested()))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => ShowMerchantLimitIncreaseRequest::run(staffMember(BankRole::ActivationOfficer, $this->s->bank), LimitIncreaseRequest::query()->firstOrFail()))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('loads a page in a fixed number of queries', function (): void {
    ($this->ask)();
    $touch = fn () => collect(ListMerchantLimitIncreaseRequests::run($this->s->owner)->items())->map(fn (MerchantLimitIncreaseView $view) => $view->toArray());

    $touch();
    DB::enableQueryLog();
    $touch();
    $baseline = count(DB::getQueryLog());
    foreach (range(1, 5) as $ignored) {
        ($this->ask)();
    }
    DB::flushQueryLog();
    $touch();

    expect(count(DB::getQueryLog()))->toBe($baseline);
});
