<?php

declare(strict_types=1);

use App\Actions\Fulfilment\ConfirmCashHandover;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Organizations\ChangeBranchStatus;
use App\Actions\Organizations\DeleteBranch;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\PaymentType;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\Branch;
use App\Models\CashCollection;
use App\Models\TayserOrganization;
use App\States\Plans\InstallmentPlanStatus\Active;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

/**
 * Closing and deleting a branch against the Fulfilment and Plans domains (MW-11.1).
 */
beforeEach(function (): void {
    Notification::fake();
    TayserOrganization::factory()->create();
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->close = fn () => ChangeBranchStatus::run($this->owner, $this->branch->fresh(), BranchStatus::Inactive);
    $this->openWork = fn (OnboardingRefused $refused) => expect($refused->reason)->toBe(OnboardingRefusalReason::BranchHasOpenOrders);
});

it('keeps a branch open while a delivery is out with a driver', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch, paymentType: PaymentType::Cash);
    Fulfilment::outWithDriver($this->manager, $order);

    expect($this->close)->toThrow($this->openWork);
});

it('keeps a branch open while a driver still holds the cash of a delivered order, then closes it', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch, paymentType: PaymentType::Cash);
    Fulfilment::outWithDriver($this->manager, $order);
    HandOverOrder::run($this->manager, $this->branch, Fulfilment::code($order), $order);

    expect($this->close)->toThrow($this->openWork);

    $cash = CashCollection::query()->whereBelongsTo($order)->sole();
    ConfirmCashHandover::run($this->manager, $cash, $cash->expected());

    expect(($this->close)()->status)->toBe(BranchStatus::Inactive);
});

it('closes a branch whose orders became installment plans: the plans go on with the store', function (): void {
    $bank = Collections::bank();
    $plan = Collections::plan(Collections::customer($bank), $this->branch, Orders::phone($this->branch));

    expect(($this->close)()->status)->toBe(BranchStatus::Inactive)
        ->and($plan->refresh()->status)->toBeInstanceOf(Active::class)
        ->and(fn () => DeleteBranch::run($this->owner, $this->branch->fresh()))->toThrow(OnboardingRefused::class, OnboardingRefusalReason::BranchInUse->value);
});

it('refuses deleting a branch being set up once it has a driver, instead of failing on the foreign key', function (): void {
    $settingUp = Branch::factory()->for($this->branch->merchant)->create(['status' => BranchStatus::SettingUp]);
    Fulfilment::driver($settingUp);

    expect(fn () => DeleteBranch::run($this->owner, $settingUp))->toThrow(OnboardingRefused::class, OnboardingRefusalReason::BranchInUse->value)
        ->and($settingUp->fresh())->not->toBeNull();
});
