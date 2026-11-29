<?php

declare(strict_types=1);

use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Actions\Organizations\ChangeBranchStatus;
use App\Actions\Organizations\DeleteBranch;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\StartSaleSession;
use App\Data\LimitIncrease\LimitIncreaseSubmission;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\Organizations\BranchStatus;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\Branch;
use App\Models\Order;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(fn () => Notification::fake());

it('raises a limit increase from an over-limit sale session, after which the flag is off (GS4-04)', function (): void {
    $branch = Orders::branch();
    $seller = staffMember(MerchantRole::Seller, branch: $branch);
    $session = StartSaleSession::run($seller, $branch, [new SaleLine(Orders::phone($branch))]);
    $customer = Orders::customer(salaryAmount: 1_000_000);

    $check = LinkSaleSessionCustomer::run($seller, $session, $customer->phone->formatE164());
    expect($check->canRequestLimitIncrease)->toBeTrue();

    $request = RequestLimitIncrease::run($seller, new LimitIncreaseSubmission(
        customer: $customer,
        requestedIncrease: Lyd::ofDirham(50_000),
        reason: LimitIncreaseReason::InstallmentAboveAvailable,
        source: $session->refresh(),
        shortfall: $check->difference,
    ));

    expect($request->source_id)->toBe($session->id)
        ->and($session->limitIncreaseRequests()->count())->toBe(1)
        ->and(LinkSaleSessionCustomer::run($seller, $session, $customer->phone->formatE164())->canRequestLimitIncrease)->toBeFalse();
});

it('keeps a branch with open orders active and never deletes a branch that has orders (MW-11.1)', function (): void {
    $branch = Orders::branch();
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    Order::factory()->for($branch)->create();

    expect(fn () => ChangeBranchStatus::run($owner, $branch, BranchStatus::Inactive))->toThrow(OnboardingRefused::class);

    $setup = Branch::factory()->for($branch->merchant)->settingUp()->create();
    Order::factory()->for($setup)->rejected()->create();

    expect(fn () => DeleteBranch::run($owner, $setup))->toThrow(OnboardingRefused::class)
        ->and(ChangeBranchStatus::run($owner, $setup, BranchStatus::Active)->status)->toBe(BranchStatus::Active);
});
