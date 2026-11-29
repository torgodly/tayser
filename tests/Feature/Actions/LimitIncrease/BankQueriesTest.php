<?php

declare(strict_types=1);

use App\Actions\Governance\RevealSensitiveField;
use App\Actions\LimitIncrease\ApproveLimitIncrease;
use App\Actions\LimitIncrease\ConsentToLimitIncrease;
use App\Actions\LimitIncrease\ListBankLimitIncreaseRequests;
use App\Actions\LimitIncrease\RecommendLimitIncrease;
use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Actions\LimitIncrease\ShowBankLimitIncreaseRequest;
use App\Actions\LimitIncrease\SummarizeBankLimitIncreaseRequests;
use App\Data\LimitIncrease\BankLimitIncreaseRow;
use App\Data\LimitIncrease\LimitIncreaseListCriteria;
use App\Enums\Governance\SensitiveField;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\LimitIncreaseScenario;

beforeEach(function (): void {
    Notification::fake();
    $this->s = new LimitIncreaseScenario;
    $this->consented = function (string $increase = '750'): LimitIncreaseRequest {
        $customer = Customer::factory()->active($this->s->bank, 3_000_000)->create();

        return ConsentToLimitIncrease::run($customer, RequestLimitIncrease::run($this->s->seller, $this->s->submission($increase, $customer)));
    };
});

it('shows an empty queue with the month\'s numbers kept (B4-06)', function (): void {
    $this->s->requested();

    expect(ListBankLimitIncreaseRequests::run($this->s->officer)->total())->toBe(0)
        ->and(SummarizeBankLimitIncreaseRequests::run($this->s->officer)->toArray()['open'])->toBe(0);
});

it('lists consented requests closest to their deadline first, with the ratio before and after (B-4.0)', function (): void {
    $this->freezeSecond();
    $first = $this->s->atBank('750');
    $this->travel(2)->hours();
    $second = ($this->consented)('300');
    $approved = ($this->consented)('100');
    ApproveLimitIncrease::run($this->s->officer, $approved, Lyd::of('100'));

    $rows = collect(ListBankLimitIncreaseRequests::run($this->s->officer)->items());
    $top = $rows->first();
    assert($top instanceof BankLimitIncreaseRow);

    expect($rows->map(fn (BankLimitIncreaseRow $row) => $row->request->id)->all())->toBe([$first->id, $second->id, $approved->id])
        ->and($top->toArray())->toMatchArray([
            'ratio_before_bps' => 3300, 'ratio_after_bps' => 5800, 'within_officer_authority' => false,
            'limit_before_amount' => 990_000, 'limit_after_amount' => 1_740_000, 'seconds_remaining' => 46 * 3600,
        ])
        ->and($rows->get(1)?->withinOfficerAuthority())->toBeTrue()
        ->and($rows->get(2)?->toArray()['seconds_remaining'])->toBeNull()
        ->and(ListBankLimitIncreaseRequests::run($this->s->officer, new LimitIncreaseListCriteria(status: 'approved'))->total())->toBe(1)
        ->and(ListBankLimitIncreaseRequests::run($this->s->officer, new LimitIncreaseListCriteria(open: true))->total())->toBe(2);
});

it('counts the tabs: new, waiting for the manager, approved and rejected this month', function (): void {
    ($this->consented)('300');
    RecommendLimitIncrease::run($this->s->officer, ($this->consented)('750'), Lyd::of('750'), 'Large');
    ApproveLimitIncrease::run($this->s->officer, ($this->consented)('100'), Lyd::of('50'));

    expect(SummarizeBankLimitIncreaseRequests::run($this->s->manager)->toArray())->toMatchArray([
        'open' => 2, 'at_bank' => 2, 'awaiting_bank_manager' => 1, 'approved' => 1, 'partially_approved' => 1, 'rejected' => 0,
    ]);
});

it('masks the salary until the viewer reveals it, with obligations and the officer\'s headroom (B-4.1)', function (): void {
    $request = $this->s->atBank('750');

    $masked = ShowBankLimitIncreaseRequest::run($this->s->officer, $request)->toArray();
    RevealSensitiveField::run($this->s->officer, $this->s->customer, SensitiveField::Salary, 'مراجعة طلب رفع الحد');
    $revealed = ShowBankLimitIncreaseRequest::run($this->s->officer, $request)->toArray();

    expect($masked['salary']['revealed'])->toBeFalse()
        ->and($masked['salary']['display'])->not->toContain('3,000')
        ->and($revealed['salary']['revealed'])->toBeTrue()
        ->and($revealed['salary']['display'])->toContain('3,000.00')
        ->and($masked)->toMatchArray([
            'existing_deductions_amount' => 0, 'tayser_installments_amount' => 0, 'officer_limit_ratio_bps' => 5000,
            'officer_max_increase_amount' => 510_000, 'recommendation' => null,
        ])
        ->and($masked['customer_consented_at'])->not->toBeNull()
        ->and(array_column($masked['timeline'], 'step'))->toBe(['requested', 'customer_consented', 'bank_decision']);
});

it('shows the officer\'s recommendation to the manager', function (): void {
    $request = $this->s->atBank('750');
    $approval = RecommendLimitIncrease::run($this->s->officer, $request, Lyd::of('600'), 'قبول جزئي 53%');

    $view = ShowBankLimitIncreaseRequest::run($this->s->manager, $request->refresh())->toArray();

    expect($view['recommendation'])->toMatchArray(['by' => $this->s->officer->name, 'increase_amount' => 600_000, 'approval_public_id' => $approval->public_id])
        ->and(array_column($view['timeline'], 'state'))->toBe(['done', 'done', 'done', 'current']);
});

it('lets Tayser watch every bank but hides requests before consent and from other banks and stores', function (): void {
    $waiting = $this->s->requested();
    $other = new LimitIncreaseScenario;
    $otherBank = $other->atBank('750');
    $tayser = staffMember(TayserRole::GeneralManager);

    expect(ListBankLimitIncreaseRequests::run($tayser)->total())->toBe(1)
        ->and(ShowBankLimitIncreaseRequest::run($tayser, $otherBank)->row->request->is($otherBank))->toBeTrue()
        ->and(fn () => ShowBankLimitIncreaseRequest::run($this->s->officer, $waiting))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => ShowBankLimitIncreaseRequest::run($this->s->officer, $otherBank))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => ShowBankLimitIncreaseRequest::run($other->seller, $otherBank))->toThrow(AuthorizationException::class)
        ->and(fn () => ListBankLimitIncreaseRequests::run($this->s->seller))->toThrow(AuthorizationException::class)
        ->and(fn () => ListBankLimitIncreaseRequests::run(staffMember(BankRole::CollectionOfficer, $this->s->bank)))->toThrow(AuthorizationException::class)
        ->and(fn () => SummarizeBankLimitIncreaseRequests::run(staffMember(MerchantRole::Owner)))->toThrow(AuthorizationException::class);
});

it('loads a page in a fixed number of queries', function (): void {
    ($this->consented)();
    $touch = fn () => collect(ListBankLimitIncreaseRequests::run($this->s->officer)->items())->map(fn (BankLimitIncreaseRow $row) => $row->toArray());

    $touch();
    DB::enableQueryLog();
    $touch();
    $baseline = count(DB::getQueryLog());
    foreach (range(1, 5) as $ignored) {
        ($this->consented)();
    }
    DB::flushQueryLog();
    $touch();

    expect(count(DB::getQueryLog()))->toBe($baseline);
});
