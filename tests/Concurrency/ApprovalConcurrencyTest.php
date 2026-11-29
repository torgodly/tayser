<?php

declare(strict_types=1);

use App\Actions\Governance\DecideApproval;
use App\Actions\LimitIncrease\ApproveLimitIncrease;
use App\Actions\LimitIncrease\ConsentToLimitIncrease;
use App\Actions\LimitIncrease\DecideLimitIncreaseRecommendation;
use App\Actions\LimitIncrease\RecommendLimitIncrease;
use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Actions\Organizations\ApproveMerchantApplication;
use App\Data\LimitIncrease\ManagerLimitDecision;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\States\LimitIncrease\Approved;
use App\States\Organizations\Approved as ApplicationApproved;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Concurrency;
use Tests\Support\LimitIncreaseScenario;
use Tests\Support\Onboarding;

beforeEach(function (): void {
    Notification::fake();
});

it('lets two officers approving two stores\' requests for one customer never pass the officer ratio together (H2)', function (): void {
    $s = new LimitIncreaseScenario;
    $first = $s->atBank('450');
    $otherSeller = staffMember(MerchantRole::Seller, branch: Branch::factory()->for(Merchant::factory())->create());
    $second = ConsentToLimitIncrease::run($s->customer, RequestLimitIncrease::run($otherSeller, $s->submission('450')));
    $otherOfficer = staffMember(BankRole::ActivationOfficer, $s->bank);

    $outcomes = Concurrency::race([
        fn () => ApproveLimitIncrease::run($s->officer, $first, Lyd::of('450')),
        fn () => ApproveLimitIncrease::run($otherOfficer, $second, Lyd::of('450')),
    ]);

    sort($outcomes);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($outcomes)->toBe([LimitIncreaseRefused::class.': above_officer_authority', Concurrency::OK])
        ->and($s->customer->refresh()->limit_ratio_bps)->toBe(4800)
        ->and($s->customer->limit_ratio_bps)->toBeLessThanOrEqual($s->bank->officer_limit_ratio_bps);
});

it('lets a manager decision from the portal and from the approvals inbox apply once, without a deadlock (M5)', function (): void {
    $s = new LimitIncreaseScenario;
    $request = $s->atBank('750');
    $approval = RecommendLimitIncrease::run($s->officer, $request, Lyd::of('750'), 'راتب ثابت');

    $outcomes = Concurrency::race([
        fn () => DecideLimitIncreaseRecommendation::run($s->manager, $request, ManagerLimitDecision::approve()),
        fn () => DecideApproval::run($s->secondManager, $approval, ApprovalDecision::Approve),
    ]);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and(count(array_filter($outcomes, fn (string $outcome): bool => $outcome === Concurrency::OK)))->toBe(1, implode(' | ', $outcomes))
        ->and($request->refresh()->status)->toBeInstanceOf(Approved::class)
        ->and($s->customer->refresh()->limit_ratio_bps)->toBe(5800);
});

it('approves a store application once when two reviewers approve it at once (M5)', function (): void {
    $application = MerchantApplication::factory()->submitted(Bank::factory()->create())->create();
    $reviewers = [Onboarding::operations(), Onboarding::operations()];

    $outcomes = Concurrency::race(array_map(fn ($reviewer): Closure => fn () => ApproveMerchantApplication::run($reviewer, $application, 2000), $reviewers));

    sort($outcomes);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($outcomes[1])->toBe(Concurrency::OK)
        ->and($outcomes[0])->toContain('wrong_step')
        ->and($application->refresh()->status)->toBeInstanceOf(ApplicationApproved::class)
        ->and(Merchant::query()->where('cr_number', $application->cr_number)->count())->toBe(1)
        ->and(Customer::query()->count())->toBe(0);
});
