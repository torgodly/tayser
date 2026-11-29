<?php

declare(strict_types=1);

use App\Actions\Catalog\RemoveProductVariant;
use App\Actions\Catalog\ReserveStock;
use App\Actions\Catalog\SetBranchStock;
use App\Actions\Orders\RejectOrder;
use App\Enums\Catalog\StockMovementType;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderRejectionReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\AuditEntry;
use App\Models\BranchStock;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Catalog;
use Tests\Support\Orders;

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->branch = Catalog::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->product = Catalog::product($this->branch, 4);
    $this->extra = ProductVariant::factory()->for($this->product)->create(['options' => ['اللون' => 'أخضر'], 'position' => 1]);
});

it('deletes a variant that never moved stock and was never ordered, with its branch stock rows (MW-2.1)', function (): void {
    BranchStock::factory()->for($this->extra, 'variant')->for($this->branch)->create(['quantity' => 0]);

    expect(RemoveProductVariant::run($this->owner, $this->product, $this->extra))->toBe(RemoveProductVariant::DELETED)
        ->and(ProductVariant::query()->whereKey($this->extra->id)->exists())->toBeFalse()
        ->and(BranchStock::query()->where('product_variant_id', $this->extra->id)->exists())->toBeFalse()
        ->and(AuditEntry::query()->where('event', AuditEvent::VariantRemoved)->exists())->toBeTrue();
});

it('archives a variant with stock history instead: its stock goes to zero through a movement and the history stays', function (): void {
    SetBranchStock::run($this->owner, $this->extra, $this->branch, 3);

    expect(RemoveProductVariant::run($this->owner, $this->product, $this->extra))->toBe(RemoveProductVariant::ARCHIVED);

    $stock = BranchStock::query()->where('product_variant_id', $this->extra->id)->sole();
    expect($this->extra->refresh()->isArchived())->toBeTrue()
        ->and([$stock->quantity, $stock->is_available])->toBe([0, false])
        ->and(StockMovement::query()->whereBelongsTo($stock, 'branchStock')->where('type', StockMovementType::Adjust)->count())->toBe(2)
        ->and($this->product->variants()->pluck('id')->all())->not->toContain($this->extra->id)
        ->and(AuditEntry::query()->where('event', AuditEvent::VariantArchived)->exists())->toBeTrue()
        ->and(fn () => RemoveProductVariant::run($this->owner, $this->product, $this->extra))->toThrow(ModelNotFoundException::class);
});

it('refuses a variant on an open order, and archives it once the order is closed (orders keep their variant)', function (): void {
    SetBranchStock::run($this->owner, $this->extra, $this->branch, 2);
    $order = Orders::place(Orders::customer(), $this->branch, $this->extra);

    expect(fn () => RemoveProductVariant::run($this->owner, $this->product, $this->extra))->toThrow(CatalogRefusal::class, 'variant_has_reservations');

    RejectOrder::run($this->owner, $order, OrderRejectionReason::OutOfStock);

    expect(RemoveProductVariant::run($this->owner, $this->product, $this->extra))->toBe(RemoveProductVariant::ARCHIVED)
        ->and($order->items()->sole()->variant?->is($this->extra))->toBeTrue();
});

it('refuses a variant on an open order even without a reservation', function (): void {
    OrderItem::factory()->for(Order::factory()->for($this->branch->merchant)->for($this->branch))->for($this->extra, 'variant')->create();

    expect(fn () => RemoveProductVariant::run($this->owner, $this->product, $this->extra))->toThrow(CatalogRefusal::class, 'variant_on_open_order');
});

it('refuses while pieces are reserved, while on an open order, and for the last variant', function (): void {
    SetBranchStock::run($this->owner, $this->extra, $this->branch, 3);
    ReserveStock::run($this->extra, $this->branch, 1, 'order_item:x@1');

    expect(fn () => RemoveProductVariant::run($this->owner, $this->product, $this->extra))->toThrow(CatalogRefusal::class, 'variant_has_reservations');

    $single = Catalog::product($this->branch);
    expect(fn () => RemoveProductVariant::run($this->owner, $single, Catalog::variant($single)))->toThrow(CatalogRefusal::class, 'last_variant');
});

it('refuses a variant of another product, a seller and another store', function (): void {
    $other = Product::factory()->withVariant()->for($this->branch->merchant)->create();

    expect(fn () => RemoveProductVariant::run($this->owner, $this->product, Catalog::variant($other)))->toThrow(ModelNotFoundException::class)
        ->and(fn () => RemoveProductVariant::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->product, $this->extra))->toThrow(AuthorizationException::class)
        ->and(fn () => RemoveProductVariant::run(staffMember(MerchantRole::Owner, Catalog::branch()->merchant), $this->product, $this->extra))->toThrow(AuthorizationException::class);
});

it('removes a variant through merchant.products.variants.destroy', function (): void {
    $this->actingAs($this->owner)
        ->delete(route('merchant.products.variants.destroy', [$this->product, $this->extra]))
        ->assertRedirect()
        ->assertSessionHas('status', 'variant_deleted');

    expect(ProductVariant::query()->whereKey($this->extra->id)->exists())->toBeFalse();
});
