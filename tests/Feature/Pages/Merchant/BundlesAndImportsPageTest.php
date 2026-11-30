<?php

declare(strict_types=1);

use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\ProductImportStatus;
use App\Enums\Identity\MerchantRole;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\ProductImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Catalog;

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->branch = Catalog::branch();
    $this->merchant = $this->branch->merchant;
    $this->category = Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);
    $this->phone = Catalog::product($this->branch, 5, ['name' => 'سامسونج A55', 'merchant_installment_amount' => 2_400_000], $this->category);
    $this->headphones = Catalog::product($this->branch, 5, ['name' => 'سماعات JBL', 'merchant_installment_amount' => 180_000], $this->category);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
});

it('loads the bundles panel on demand with customer prices and the active limit', function (): void {
    $this->actingAs($this->owner)->post(route('merchant.bundles.store'), [
        'name' => 'باقة العودة للمدارس', 'products' => [$this->phone->public_id, $this->headphones->public_id], 'price' => '2450.00', 'active' => true,
    ])->assertSessionHas('status', 'bundle_saved');

    $this->get(route('merchant.products'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->missing('bundles')
            ->reloadOnly('bundles', fn (Assert $reload): Assert => $reload
                ->where('bundles.active', 1)
                ->where('bundles.max', 3)
                ->where('bundles.list.0.status', 'active')
                ->where('bundles.list.0.price', 2_450_000)
                ->has('bundles.list.0.quote.installment_price')
                ->has('bundles.candidates', 2)));
});

it('previews a bundle\'s customer price and saving, edits it and stops it', function (): void {
    $this->actingAs($this->owner)->postJson(route('merchant.bundles.quote'), ['products' => [$this->phone->public_id, $this->headphones->public_id], 'price' => '2450.00'])
        ->assertOk()->assertJsonStructure(['installment_price', 'plan', 'cash_price', 'saving']);

    $this->post(route('merchant.bundles.store'), ['name' => 'باقة', 'products' => [$this->phone->public_id, $this->headphones->public_id], 'price' => '2450.00']);
    $bundle = Bundle::query()->sole();

    $this->put(route('merchant.bundles.update', $bundle), ['name' => 'باقة المدارس', 'products' => [$this->phone->public_id, $this->headphones->public_id], 'price' => '2500.00', 'active' => true])
        ->assertSessionHas('status', 'bundle_saved');
    expect($bundle->refresh()->merchant_installment_amount)->toBe(2_500_000);

    $this->post(route('merchant.bundles.stop', $bundle))->assertSessionHas('status', 'bundle_stopped');
    expect($bundle->refresh()->status)->toBe(BundleStatus::Stopped);
});

it('refuses a bundle with another store\'s product, and sellers', function (): void {
    $foreign = Catalog::product(Catalog::branch(), 3, [], $this->category);

    $this->actingAs($this->owner)->post(route('merchant.bundles.store'), ['name' => 'باقة', 'products' => [$this->phone->public_id, $foreign->public_id], 'price' => '100'])->assertNotFound();
    $this->actingAs($this->seller)->postJson(route('merchant.bundles.quote'), ['products' => [$this->phone->public_id], 'price' => '100'])->assertForbidden();
});

it('downloads the template, starts an import and shows it in the window and on its page', function (): void {
    Queue::fake();

    $this->actingAs($this->owner)->get(route('merchant.products.import-template'))->assertOk()->assertHeader('content-disposition', "attachment; filename=tayser-products-template.xlsx; filename*=utf-8''".rawurlencode('قالب منتجات تيسير شوب.xlsx'));
    $this->post(route('merchant.products.imports.store'), ['file' => UploadedFile::fake()->create('catalog.xlsx', 10), 'branch' => $this->branch->public_id])
        ->assertRedirect();

    $import = ProductImport::query()->sole();
    expect($import->status)->toBe(ProductImportStatus::Processing)->and($import->branch_id)->toBe($this->branch->id);

    $this->get(route('merchant.products', ['import' => $import->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('import.status', 'processing')->where('import.file_name', 'catalog.xlsx'));
    $this->get(route('merchant.products.imports.show', $import))
        ->assertInertia(fn (Assert $page): Assert => $page->component('merchant/product-import')->where('import.public_id', $import->public_id));
    $this->get(route('merchant.products.imports.errors', $import))->assertNotFound();
});

it('refuses a one-product bundle with its own Arabic message', function (): void {
    $this->owner->forceFill(['locale' => 'ar'])->save();

    $this->actingAs($this->owner)->post(route('merchant.bundles.store'), ['name' => 'باقة', 'products' => [$this->phone->public_id], 'price' => '100'])
        ->assertSessionHasErrors(['products' => 'اختر منتجين على الأقل للباقة.']);
});

it('hides another store\'s import', function (): void {
    $other = ProductImport::factory()->create(['branch_id' => Catalog::branch()->id]);

    $this->actingAs($this->owner)->get(route('merchant.products.imports.show', $other))->assertNotFound();
    $this->get(route('merchant.products', ['import' => $other->public_id]))->assertNotFound();
});
