<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Models\Category;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\Published;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Catalog;

beforeEach(function (): void {
    Storage::fake('local');
    $this->branch = Catalog::branch();
    $this->merchant = $this->branch->merchant;
    $this->category = Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);
    $this->product = Catalog::product($this->branch, 8, ['name' => 'سامسونج Galaxy A55', 'merchant_installment_amount' => 3_750_000], $this->category);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
});

it('lists the products with explicit fields, the deferred KPI counts and the managers\' abilities', function (): void {
    $this->actingAs($this->manager)->get(route('merchant.products'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/products')
            ->where('can', ['manage' => true, 'stock' => true, 'prices' => true])
            ->where('products.meta.total', 1)
            ->has('products.data.0', fn (Assert $row): Assert => $row
                ->where('public_id', $this->product->public_id)
                ->where('price', 3_750_000)
                ->where('visibility', 'published')
                ->where('stock', ['available' => 8, 'reserved' => 0, 'tracked' => true, 'low' => null])
                ->etc())
            ->missing('products.data.0.id')
            ->missing('products.data.0.cost_amount')
            ->missing('counts')
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload->where('counts.all', 1)->where('counts.published', 1)));
});

it('shows sellers the products read-only and refuses them every change', function (): void {
    $this->actingAs($this->seller)->get(route('merchant.products'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('can.manage', false));

    $this->post(route('merchant.products.store'), ['name' => 'x', 'category' => $this->category->public_id])->assertForbidden();
    $this->put(route('merchant.products.update', $this->product), ['name' => 'y'])->assertForbidden();
    $this->post(route('merchant.products.archive.store', $this->product))->assertForbidden();
    $this->post(route('merchant.bundles.store'), [])->assertForbidden();
});

it('hides another store\'s products', function (): void {
    $other = Catalog::product(Catalog::branch(), 3, [], $this->category);

    $this->actingAs($this->owner)->get(route('merchant.products', ['product' => $other->public_id, 'panel' => 'edit']))->assertNotFound();
    $this->put(route('merchant.products.update', $other), ['name' => 'سرقة'])->assertNotFound();
    $this->get(route('merchant.products.images.show', [$other, $other->getFirstMedia(Product::IMAGES)?->uuid]))->assertOk();
    $other->forceFill(['status' => Draft::$name])->save();
    $this->get(route('merchant.products.images.show', [$other, $other->getFirstMedia(Product::IMAGES)?->uuid]))->assertNotFound();
});

it('filters by tab, search and category, and accepts the home page\'s low-stock link', function (): void {
    $draft = Product::factory()->withVariant($this->branch, 1)->for($this->merchant)->for(Category::factory()->create())->create(['name' => 'مكيف شارب']);

    $this->actingAs($this->owner)->get(route('merchant.products', ['tab' => 'drafts']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.tab', 'drafts')->where('products.data.0.public_id', $draft->public_id)->where('products.meta.total', 1));
    $this->get(route('merchant.products', ['search' => 'Galaxy']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('products.meta.total', 1)->where('products.data.0.public_id', $this->product->public_id));
    $this->get(route('merchant.products', ['category' => $this->category->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('products.meta.total', 1));
    $this->get(route('merchant.products', ['stock' => 'low']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.tab', 'running_low')->where('products.data.0.public_id', $draft->public_id));
});

it('opens a product\'s panel with its variants, stock per branch, customer quote and open orders', function (): void {
    $this->actingAs($this->manager)->get(route('merchant.products', ['product' => $this->product->public_id, 'panel' => 'quick']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('product.public_id', $this->product->public_id)
            ->where('product.open_orders', 0)
            ->where('product.variants.0.stocks.0.quantity', 8)
            ->where('product.variants.0.stocks.0.can_manage', true)
            ->has('product.variants.0.quote.installment_price')
            ->missing('product.variants.0.quote.rate_bps'));
});

it('creates a draft with images and stock, then opens the pre-publish review and publishes it', function (): void {
    $this->actingAs($this->owner)->post(route('merchant.products.store'), [
        'name' => 'لابتوب HP 15', 'category' => $this->category->public_id, 'price' => '3450.00',
        'images' => [UploadedFile::fake()->image('hp.jpg', 800, 800)],
        'stock' => [['branch' => $this->branch->public_id, 'quantity' => 6]],
        'specs' => [['label' => 'الماركة', 'value' => 'HP']],
        'publish' => 1,
    ])->assertRedirect();

    $created = Product::query()->where('name', 'لابتوب HP 15')->sole();
    expect($created->status)->toBeInstanceOf(Draft::class)->and($created->specs)->toBe(['الماركة' => 'HP'])
        ->and(Catalog::stock($created, $this->branch)->quantity)->toBe(6);

    $this->get(route('merchant.products', ['review' => $created->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('review.ready', true)->where('review.stock', 6)->where('review.images', 1));
    $this->post(route('merchant.products.publication.store', $created))->assertRedirect();
    expect($created->refresh()->status)->toBeInstanceOf(Published::class);
});

it('asks to confirm a price change above 30% and saves it once confirmed', function (): void {
    $this->actingAs($this->manager)->put(route('merchant.products.update', $this->product), ['price' => '6000.00'])
        ->assertSessionHasErrors('large_price_change');
    expect($this->product->refresh()->merchant_installment_amount)->toBe(3_750_000);

    $this->put(route('merchant.products.update', $this->product), ['price' => '6000.00', 'confirm_large_price_change' => true])
        ->assertSessionHas('status', 'price_updated');
    expect($this->product->refresh()->merchant_installment_amount)->toBe(6_000_000);
});

it('quick-edits a variant\'s price and its quantity at the manager\'s branch', function (): void {
    $variant = Catalog::variant($this->product);

    $this->actingAs($this->manager)->put(route('merchant.products.quick.update', $this->product), [
        'variants' => [['public_id' => $variant->public_id, 'price' => '3900.00', 'quantity' => 12]],
    ])->assertSessionHas('status', 'quick_saved');

    expect($variant->refresh()->merchant_installment_amount)->toBe(3_900_000)
        ->and(Catalog::stock($this->product, $this->branch)->quantity)->toBe(12);
});

it('archives selected products and changes their prices in bulk', function (): void {
    $this->actingAs($this->owner)->post(route('merchant.products.prices.store'), ['products' => [$this->product->public_id], 'percent' => 10])
        ->assertSessionHas('status', 'prices_changed');
    expect($this->product->refresh()->merchant_installment_amount)->toBe(4_125_000);

    $this->post(route('merchant.products.archive-many.store'), ['products' => [$this->product->public_id]])->assertSessionHas('status', 'products_archived');
    expect($this->product->refresh()->status)->toBeInstanceOf(Archived::class);
});

it('adds variants for new option combinations and keeps the specs', function (): void {
    $this->actingAs($this->owner)->put(route('merchant.products.options.update', $this->product), [
        'options' => [['name' => 'اللون', 'values' => ['أسود', 'أزرق']]],
        'specs' => [['label' => 'الشاشة', 'value' => '6.6 بوصة']],
    ])->assertSessionHas('status', 'options_saved');

    expect($this->product->variants()->count())->toBe(2)
        ->and($this->product->refresh()->specs)->toBe(['الشاشة' => '6.6 بوصة']);
});

it('previews the customer price from the server\'s pricing without the rate', function (): void {
    $this->actingAs($this->owner)->postJson(route('merchant.products.quote'), ['category' => $this->category->public_id, 'price' => '3450.00'])
        ->assertOk()
        ->assertJsonStructure(['installment_price', 'plan', 'cash_price'])
        ->assertJsonMissingPath('rate_bps');

    $this->actingAs($this->seller)->postJson(route('merchant.products.quote'), ['category' => $this->category->public_id, 'price' => '1'])->assertForbidden();
});
