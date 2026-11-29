<?php

declare(strict_types=1);

use App\Actions\Fulfilment\HandOverOrder;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\SaleType;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Events\Orders\OrderDelivered;
use App\Models\Order;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

/**
 * M1 (wave 3 review): the cash share accrues on OrderDelivered after the delivery commits, so a
 * listener failure would lose it. The hourly job accrues every delivered cash order still without
 * one, once.
 */
it('accrues the share of a delivered cash order the listener missed, once, and nothing else', function (): void {
    Notification::fake();
    TayserOrganization::factory()->create();
    $branch = Orders::branch();
    $manager = staffMember(MerchantRole::BranchManager, branch: $branch);
    $cash = Fulfilment::readyOrder($manager, $branch, paymentType: PaymentType::Cash, fulfilment: FulfilmentMethod::Pickup);
    $installment = Order::factory()->delivered()->create();

    Event::fake([OrderDelivered::class]); // the listener never runs, as if it threw after commit
    HandOverOrder::run($manager, $branch, Fulfilment::code($cash), $cash);
    expect(ShareAccrual::query()->count())->toBe(0);

    $this->artisan('fulfilment:accrue-missing-cash-shares')->assertSuccessful();
    $this->artisan('fulfilment:accrue-missing-cash-shares')->assertSuccessful();

    $accrual = ShareAccrual::query()->sole();
    expect($accrual->source->is($cash))->toBeTrue()
        ->and($accrual->sale_type)->toBe(SaleType::Cash)
        ->and($accrual->base_amount)->toBe($cash->refresh()->total_amount)
        ->and($accrual->rate_bps)->toBe($cash->rate_bps)
        ->and(ShareAccrual::query()->where('source_id', $installment->id)->exists())->toBeFalse();
});
