<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Models\Category;
use App\Settings\OperationsSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Catalog;

/**
 * The operations setting `sellers_see_product_prices` (default on, ADR 0006 «Operations settings»):
 * off, a seller's product rows, bundles and bundle products carry no price fields at all.
 */
beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->branch = Catalog::branch();
    $this->merchant = $this->branch->merchant;
    $category = Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);
    $this->phone = Catalog::product($this->branch, 5, ['name' => 'سامسونج A55', 'merchant_installment_amount' => 2_400_000, 'price_changed_at' => now(), 'previous_installment_amount' => 2_500_000], $category);
    $this->headphones = Catalog::product($this->branch, 5, ['name' => 'سماعات JBL', 'merchant_installment_amount' => 180_000], $category);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);

    $this->actingAs($this->owner)->post(route('merchant.bundles.store'), [
        'name' => 'باقة العودة للمدارس', 'products' => [$this->phone->public_id, $this->headphones->public_id], 'price' => '2450.00', 'active' => true,
    ])->assertSessionHas('status', 'bundle_saved');
});

it('shows sellers the store\'s prices by default', function (): void {
    expect(app(OperationsSettings::class)->sellers_see_product_prices)->toBeTrue();

    $this->actingAs($this->seller)->get(route('merchant.products', ['sort' => 'price']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('can.prices', true)
            ->where('filters.sort', 'price')
            ->where('products.data.0.price', 180_000)
            ->where('products.data.1.price_change.previous_price', 2_500_000)
            ->reloadOnly('bundles', fn (Assert $reload): Assert => $reload
                ->where('bundles.list.0.price', 2_450_000)
                ->has('bundles.list.0.quote')
                ->has('bundles.list.0.products.0.price')
                ->has('bundles.candidates.0.price')));
});

it('sends sellers no price fields at all when the setting is off', function (): void {
    OperationsSettings::fake(['sellers_see_product_prices' => false]);

    $this->actingAs($this->seller)->get(route('merchant.products', ['sort' => 'price']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('can.prices', false)
            ->where('filters.sort', null)
            ->has('products.data', 2)
            ->missing('products.data.0.price')
            ->missing('products.data.0.price_change')
            ->missing('products.data.1.price')
            ->missing('products.data.1.price_change')
            ->reloadOnly('bundles', fn (Assert $reload): Assert => $reload
                ->where('bundles.list.0.name', 'باقة العودة للمدارس')
                ->missing('bundles.list.0.price')
                ->missing('bundles.list.0.quote')
                ->missing('bundles.list.0.products.0.price')
                ->missing('bundles.list.0.products.1.price')
                ->missing('bundles.candidates.0.price')
                ->missing('bundles.candidates.1.price')));
});

it('keeps prices for owners and branch managers whatever the setting', function (bool $sellersSee): void {
    OperationsSettings::fake(['sellers_see_product_prices' => $sellersSee]);
    $manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);

    foreach ([$this->owner, $manager] as $staff) {
        $this->actingAs($staff)->get(route('merchant.products'))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('can.prices', true)
                ->has('products.data.0.price')
                ->has('products.data.0.price_change'));
    }
})->with([true, false]);
