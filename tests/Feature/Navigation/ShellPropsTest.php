<?php

declare(strict_types=1);

use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\Branch;
use App\Models\Order;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return list<string>
 */
function navKeys(Assert $page, string $group): array
{
    $groups = collect($page->toArray()['props']['shell']['navigation']['groups']);

    return collect($groups->firstWhere('key', $group)['items'] ?? [])->pluck('key')->all();
}

it('shares the shell with explicit fields only', function (): void {
    $branch = Branch::factory()->create(['name' => 'فرع قرجي']);
    $manager = staffMember(MerchantRole::BranchManager, branch: $branch);

    $this->actingAs($manager)->get(route('merchant.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('shell', fn (Assert $shell): Assert => $shell
                ->where('context', ['organization' => $branch->merchant->trade_name, 'branch' => 'فرع قرجي', 'team' => null])
                ->where('notifications', ['feed_url' => '/merchant/notifications/feed', 'page_url' => '/merchant/notifications'])
                ->where('pickup_code_length', 4)
                ->has('navigation', fn (Assert $navigation): Assert => $navigation
                    ->where('current', ['group' => 'home', 'item' => 'dashboard'])
                    ->has('groups.0', fn (Assert $group): Assert => $group
                        ->where('key', 'home')
                        ->where('bottom', false)
                        ->has('items.0', fn (Assert $item): Assert => $item
                            ->where('key', 'dashboard')
                            ->where('href', '/merchant')
                            ->where('current', true)))
                    ->has('groups')
                    ->has('shortcuts')))
            ->has('auth.user', fn (Assert $user): Assert => $user
                ->hasAll(['public_id', 'name', 'organization', 'role', 'permissions'])
                ->missing('id')
                ->missing('phone')
                ->missing('email')
                ->missing('national_id'))
            ->missing('shell_counts'));
});

it('hides the pages a seller may not open', function (): void {
    $seller = staffMember(MerchantRole::Seller, branch: Branch::factory()->create());

    $this->actingAs($seller)->get(route('merchant.dashboard'))
        ->assertInertia(function (Assert $page): Assert {
            $groups = collect($page->toArray()['props']['shell']['navigation']['groups'])->pluck('key')->all();

            expect($groups)->not->toContain('finance')
                ->and(navKeys($page, 'home'))->toBe(['dashboard', 'new_sale', 'conversations'])
                ->and(navKeys($page, 'settings'))->toBe(['security']);

            return $page;
        });
});

it('shows an owner every merchant group in design order', function (): void {
    $this->actingAs(staffMember(MerchantRole::Owner))->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('shell.navigation.groups', fn ($groups): bool => collect($groups)->pluck('key')->all() === ['home', 'sales', 'store', 'finance', 'help', 'settings'])
            ->where('shell.navigation.shortcuts.0.href', '/merchant/orders?status=new'));
});

it('opens the group of the current page and marks only that page', function (): void {
    $this->actingAs(staffMember(BankRole::ActivationOfficer))->get(route('bank.activations'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('bank/placeholder')
            ->where('page', 'activations')
            ->where('shell.navigation.current', ['group' => 'customers', 'item' => 'activations'])
            ->where('shell.navigation.groups', fn ($groups): bool => collect($groups)->flatMap(fn (array $group): array => $group['items'])->where('current', true)->pluck('key')->all() === ['activations']));
});

it('marks الحوكمة › الإعدادات as current on every admin settings page', function (string $route): void {
    $this->actingAs(staffMember(TayserRole::GeneralManager))->get(route($route))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('shell.navigation.current', ['group' => 'governance', 'item' => 'settings'])
            ->where('shell.context.team', 'general_manager'));
})->with(['admin.settings.team', 'admin.settings.policies']);

it('shows bank staff as bank-wide on the context card', function (): void {
    $this->actingAs(staffMember(BankRole::Manager))->get(route('bank.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('shell.context.branch', null)->where('shell.context.team', 'all_branches'));
});

it('refuses a placeholder page without its permission', function (): void {
    $seller = staffMember(MerchantRole::Seller, branch: Branch::factory()->create());

    $this->actingAs($seller)->get(route('merchant.accounting'))->assertForbidden();
    $this->actingAs($seller)->get(route('merchant.help'))->assertOk();
});

it('registers every placeholder page behind its portal guard', function (string $portal, TayserRole|BankRole|MerchantRole $role, string $route): void {
    $this->actingAs(staffMember($role))->get(route("{$portal}.{$route}"))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component("{$portal}/placeholder"));
})->with([
    'merchant orders' => ['merchant', MerchantRole::Owner, 'orders'],
    'merchant settings' => ['merchant', MerchantRole::Owner, 'settings.transfer-account'],
    'bank deductions' => ['bank', BankRole::CollectionOfficer, 'deductions'],
    'admin team' => ['admin', TayserRole::GeneralManager, 'settings.team'],
]);

it('loads the counters after the page, scoped to the user\'s branch', function (): void {
    $branch = Branch::factory()->create();
    $seller = staffMember(MerchantRole::Seller, branch: $branch);
    Order::factory()->count(2)->for($branch)->create();
    Order::factory()->for($branch)->accepted()->create();
    Order::factory()->create();

    $this->actingAs($seller)->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->missing('shell_counts')
            ->loadDeferredProps('shell', fn (Assert $reload): Assert => $reload
                ->where('shell_counts', ['notifications' => 0, 'needs_action' => 2, 'items' => ['orders' => 2, 'limit_requests' => 0, 'conversations' => 0], 'late_bank' => null])));
});

it('shares no shell to guests or outside a portal', function (): void {
    $this->get(route('merchant.login'))->assertInertia(fn (Assert $page): Assert => $page->where('shell', null));
    $this->get(route('home'))->assertInertia(fn (Assert $page): Assert => $page->where('shell', null));
});
