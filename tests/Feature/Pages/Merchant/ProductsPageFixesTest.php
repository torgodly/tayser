<?php

declare(strict_types=1);

use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Models\AuditEntry;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Catalog;

beforeEach(function (): void {
    Storage::fake('local');
    $this->branch = Catalog::branch();
    $this->merchant = $this->branch->merchant;
    $this->category = Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);
    $this->cheap = Catalog::product($this->branch, 8, ['name' => 'سماعات', 'merchant_installment_amount' => 300_000], $this->category);
    $this->dear = Catalog::product($this->branch, 1, ['name' => 'لابتوب', 'merchant_installment_amount' => 2_400_000], $this->category);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
});

it('changes the price of several products at once without lazy loading their store (QA M04)', function (): void {
    $this->actingAs($this->owner)->post(route('merchant.products.prices.store'), [
        'products' => [$this->cheap->public_id, $this->dear->public_id],
        'percent' => 10,
    ])->assertSessionHas('status', 'prices_changed');

    expect($this->cheap->refresh()->merchant_installment_amount)->toBe(330_000)
        ->and($this->dear->refresh()->merchant_installment_amount)->toBe(2_640_000)
        ->and($this->dear->previous_installment_amount)->toBe(2_400_000);
});

it('never offers the edit panels or the review to read-only sellers', function (): void {
    $this->actingAs($this->seller)->get(route('merchant.products', ['product' => $this->cheap->public_id, 'panel' => 'edit', 'review' => $this->cheap->public_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('product', null)->where('review', null)->where('can.manage', false));
    $this->put(route('merchant.products.quick.update', $this->cheap), ['variants' => []])->assertForbidden();
});

it('sorts by the price the row shows, both ways', function (): void {
    $this->actingAs($this->owner);
    $names = fn (string $sort): array => $this->get(route('merchant.products', ['sort' => $sort]))
        ->viewData('page')['props']['products']['data'];

    expect(array_column($names('price'), 'name'))->toBe(['سماعات', 'لابتوب'])
        ->and(array_column($names('-price'), 'name'))->toBe(['لابتوب', 'سماعات']);
    $this->get(route('merchant.products', ['sort' => 'name']))->assertInertia(fn (Assert $page): Assert => $page->where('filters.sort', null));
});

it('shows the low line\'s own figure and branch on running-low rows', function (): void {
    $this->actingAs($this->owner)->get(route('merchant.products', ['tab' => 'running_low']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('products.meta.total', 1)
            ->where('products.data.0.stock.low', ['available' => 1, 'branch' => $this->branch->name, 'variant' => null]));
});

it('restores an archived product as a draft from its row, audited; sellers may not', function (): void {
    $this->cheap->forceFill(['status' => Archived::$name, 'archived_at' => now()])->save();

    $this->actingAs($this->seller)->post(route('merchant.products.restore.store', $this->cheap))->assertForbidden();
    $this->actingAs($this->owner)->post(route('merchant.products.restore.store', $this->cheap))->assertSessionHas('status', 'product_restored');

    expect($this->cheap->refresh()->status)->toBeInstanceOf(Draft::class)
        ->and($this->cheap->archived_at)->toBeNull()
        ->and(AuditEntry::query()->where('event', AuditEvent::ProductRestored)->exists())->toBeTrue();
    $this->post(route('merchant.products.restore.store', $this->cheap))->assertSessionHasErrors();
});

it('marks the bundle picker\'s products that would stop a bundle, and names what stopped one', function (): void {
    $draft = Product::factory()->withVariant($this->branch, 4)->for($this->merchant)->for($this->category)->create(['name' => 'مسودة']);
    $soldOut = Catalog::product($this->branch, 0, ['name' => 'نفد'], $this->category);
    $bundle = Bundle::factory()->for($this->merchant)->autoStopped()->create();
    $bundle->products()->attach([$this->cheap->id, $soldOut->id]);

    $this->actingAs($this->owner)->get(route('merchant.products'))
        ->assertInertia(fn (Assert $page): Assert => $page->reloadOnly('bundles', fn (Assert $reload): Assert => $reload
            ->where('bundles.list.0.stop_reason', 'sold_out')
            ->where('bundles.list.0.sold_out', 'نفد')
            ->where('bundles.candidates', fn ($candidates): bool => collect($candidates)->pluck('unavailable', 'public_id')->sortKeys()->all() === collect([
                $draft->public_id => 'draft',
                $soldOut->public_id => 'sold_out',
                $this->cheap->public_id => null,
                $this->dear->public_id => null,
            ])->sortKeys()->all())));
});

it('counts today\'s price changes for the subtitle', function (): void {
    $this->dear->forceFill(['price_changed_at' => now(), 'previous_installment_amount' => 2_000_000])->save();

    $this->actingAs($this->owner)->get(route('merchant.products'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('products.data.0.price_change.previous_price', 2_000_000)
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload->where('counts.price_changed_today', 1)));
});
