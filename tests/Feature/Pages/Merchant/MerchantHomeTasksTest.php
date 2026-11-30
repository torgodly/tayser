<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
});

/**
 * A plan of an order at the branch with this month's installment.
 */
function homeInstallment(Branch $branch, int $amount, string $status = 'scheduled'): Installment
{
    $order = Order::factory()->for($branch)->delivered()->create();
    $plan = InstallmentPlan::factory()->for($order)->create();

    return Installment::factory()->for($plan, 'plan')->create([
        'amount' => $amount, 'status' => $status, 'due_month' => now('Africa/Tripoli')->startOfMonth()->toDateString(),
    ]);
}

it('gives the branch manager this month\'s installments of their branch only, with the one not deducted', function (): void {
    homeInstallment($this->branch, 375_000);
    $failed = homeInstallment($this->branch, 1_170_000, MovedToEnd::$name);
    homeInstallment(Branch::factory()->for($this->merchant)->create(), 900_000);
    $manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);

    $this->actingAs($manager)->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('can.installments', true)
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload
                ->where('kpis.installments', ['count' => 2, 'amount' => 1_545_000])
                ->where('tasks', fn ($tasks): bool => collect($tasks)->contains(fn ($task): bool => $task['key'] === 'installments_not_deducted'
                    && $task['count'] === 1 && $task['references'] === [$failed->plan->customer->shopperDisplayName().' · '.$failed->plan->order->reference]))));

    $this->actingAs(staffMember(MerchantRole::Owner, $this->merchant))->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload->where('kpis.installments.amount', 2_445_000)));
});

it('names the product running low with what is left and what accepted orders hold', function (): void {
    $variant = Orders::phone($this->branch, 5);
    BranchStock::query()->whereBelongsTo($variant, 'variant')->update(['reserved' => 3]);

    $this->actingAs(staffMember(MerchantRole::BranchManager, branch: $this->branch))->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload
                ->where('tasks', fn ($tasks): bool => collect($tasks)->contains(fn ($task): bool => $task['key'] === 'running_low'
                    && $task['stock'] === ['product' => 'سامسونج Galaxy A55', 'available' => 2, 'reserved' => 3]))));
});

it('remembers on the account that the user finished the home tour, for every device', function (): void {
    $manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);

    $this->actingAs($manager)->get(route('merchant.dashboard'))->assertInertia(fn (Assert $page): Assert => $page->where('tour_seen', false));
    $this->actingAs($manager)->from(route('merchant.dashboard'))->post(route('merchant.home-tour.dismiss'))->assertRedirect(route('merchant.dashboard'));
    $seenAt = $manager->refresh()->home_tour_seen_at;
    $this->post(route('merchant.home-tour.dismiss'));

    expect($seenAt)->not->toBeNull()
        ->and($manager->refresh()->home_tour_seen_at?->equalTo($seenAt))->toBeTrue()
        ->and(staffMember(MerchantRole::Seller, branch: $this->branch)->home_tour_seen_at)->toBeNull();
    $this->get(route('merchant.dashboard'))->assertInertia(fn (Assert $page): Assert => $page->where('tour_seen', true));
});

it('sends a guest to sign in instead of saving the tour', function (): void {
    $this->post(route('merchant.home-tour.dismiss'))->assertRedirect();
});
