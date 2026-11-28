<?php

declare(strict_types=1);

use App\Actions\Catalog\CommitStock;
use App\Actions\Catalog\ReleaseStock;
use App\Actions\Catalog\ReserveStock;
use App\Actions\Catalog\SetBranchStock;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\StockLevel;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Events\Catalog\ProductRestocked;
use App\Events\Catalog\ProductSoldOut;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\AuditEntry;
use App\Models\StockMovement;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\Catalog;

beforeEach(fn () => Storage::fake('local'));

describe('the reserve / release / commit API for Orders', function (): void {
    it('reserves, releases and commits, keeping available = quantity − reserved', function (): void {
        $branch = Catalog::branch();
        $product = Catalog::product($branch, 5);
        $variant = Catalog::variant($product);

        $stock = ReserveStock::run($variant, $branch, 2, 'order_item:1');
        expect([$stock->quantity, $stock->reserved, $stock->available()])->toBe([5, 2, 3]);

        $stock = ReleaseStock::run($variant, $branch, 1, 'order_item:1');
        expect([$stock->quantity, $stock->reserved, $stock->available()])->toBe([5, 1, 4]);

        $stock = CommitStock::run($variant, $branch, 1, 'order_item:1');
        expect([$stock->quantity, $stock->reserved, $stock->available()])->toBe([4, 0, 4])
            ->and(StockMovement::query()->count())->toBe(3);
    });

    it('is idempotent per reference: a retried call changes nothing', function (): void {
        $branch = Catalog::branch();
        $variant = Catalog::variant(Catalog::product($branch, 5));

        ReserveStock::run($variant, $branch, 2, 'order_item:7');
        $again = ReserveStock::run($variant, $branch, 2, 'order_item:7');

        expect($again->reserved)->toBe(2)->and(StockMovement::query()->count())->toBe(1);
    });

    it('never reserves more than is available, so the last piece goes to one order only', function (): void {
        $branch = Catalog::branch();
        $variant = Catalog::variant(Catalog::product($branch, 1));

        ReserveStock::run($variant, $branch, 1, 'order_item:a');

        expect(fn () => ReserveStock::run($variant, $branch, 1, 'order_item:b'))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::InsufficientStock)
                ->and($refusal->details['available'])->toBe(0));
    });

    it('refuses a branch switched off, a branch without stock, and releasing or committing more than reserved', function (): void {
        $branch = Catalog::branch();
        $product = Catalog::product($branch, 5);
        $variant = Catalog::variant($product);

        expect(fn () => ReleaseStock::run($variant, $branch, 1, 'x'))->toThrow(CatalogRefusal::class)
            ->and(fn () => CommitStock::run($variant, $branch, 1, 'x'))->toThrow(CatalogRefusal::class)
            ->and(fn () => ReserveStock::run($variant, Catalog::branch($branch->merchant), 1, 'x'))->toThrow(CatalogRefusal::class)
            ->and(fn () => ReserveStock::run($variant, $branch, 0, 'x'))->toThrow(InvalidArgumentException::class);

        Catalog::stock($product, $branch)->update(['is_available' => false]);

        expect(fn () => ReserveStock::run($variant, $branch, 1, 'y'))->toThrow(CatalogRefusal::class);
    });

    it('announces when the product sells out across branches and when it comes back', function (): void {
        Event::fake([ProductSoldOut::class, ProductRestocked::class]);
        $branch = Catalog::branch();
        $other = Catalog::branch($branch->merchant);
        $product = Catalog::product($branch, 1);
        $variant = Catalog::variant($product);

        ReserveStock::run($variant, $branch, 1, 'r1');
        Event::assertDispatchedTimes(ProductSoldOut::class, 1);

        SetBranchStock::run(staffMember(MerchantRole::Owner, $branch->merchant), $variant, $other, 3);
        Event::assertDispatched(ProductRestocked::class, fn (ProductRestocked $event): bool => $event->product->is($product));

        CommitStock::run($variant, $branch, 1, 'r1');
        Event::assertDispatchedTimes(ProductSoldOut::class, 1);
    });
});

describe('SetBranchStock', function (): void {
    it('sets a branch quantity, audits it and gives the low and out signals', function (): void {
        $branch = Catalog::branch();
        $product = Catalog::product($branch, 10);
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);

        $stock = SetBranchStock::run($owner, Catalog::variant($product), $branch, 2);
        expect($stock->level())->toBe(StockLevel::Low);

        $stock = SetBranchStock::run($owner, Catalog::variant($product), $branch, 3);
        expect($stock->level())->toBe(StockLevel::InStock);

        $stock = SetBranchStock::run($owner, Catalog::variant($product), $branch, 3, false);
        expect($stock->level())->toBe(StockLevel::Out)
            ->and(AuditEntry::query()->where('event', AuditEvent::StockAdjusted->value)->count())->toBe(3);
    });

    it('creates the stock row for a branch that had none', function (): void {
        $branch = Catalog::branch();
        $product = Catalog::product($branch);
        $second = Catalog::branch($branch->merchant);

        expect(SetBranchStock::run(staffMember(MerchantRole::Owner, $branch->merchant), Catalog::variant($product), $second, 4)->available())->toBe(4);
    });

    it('never goes below what orders reserved, nor below zero', function (): void {
        $branch = Catalog::branch();
        $product = Catalog::product($branch, 5);
        ReserveStock::run(Catalog::variant($product), $branch, 3, 'o1');
        $owner = staffMember(MerchantRole::Owner, $branch->merchant);

        expect(fn () => SetBranchStock::run($owner, Catalog::variant($product), $branch, 2))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::QuantityBelowReserved))
            ->and(fn () => SetBranchStock::run($owner, Catalog::variant($product), $branch, -1))->toThrow(ValidationException::class)
            ->and(Catalog::stock($product, $branch)->quantity)->toBe(5);
    });

    it('lets a branch manager change only their own branch, and never sellers, other stores or Tayser', function (): void {
        $branch = Catalog::branch();
        $other = Catalog::branch($branch->merchant);
        $product = Catalog::product($branch);
        $variant = Catalog::variant($product);
        $manager = staffMember(MerchantRole::BranchManager, branch: $branch);

        expect(SetBranchStock::run($manager, $variant, $branch, 7)->quantity)->toBe(7)
            ->and(fn () => SetBranchStock::run($manager, $variant, $other, 7))->toThrow(fn (AuthorizationException $e) => expect($e->status())->toBe(404))
            ->and(fn () => SetBranchStock::run(staffMember(MerchantRole::Seller, branch: $branch), $variant, $branch, 1))->toThrow(AuthorizationException::class)
            ->and(fn () => SetBranchStock::run(staffMember(MerchantRole::Owner), $variant, $branch, 1))->toThrow(AuthorizationException::class)
            ->and(fn () => SetBranchStock::run(staffMember(TayserRole::GeneralManager), $variant, $branch, 1))->toThrow(AuthorizationException::class)
            ->and(fn () => SetBranchStock::run(staffMember(MerchantRole::Owner, $branch->merchant), $variant, Catalog::branch(), 1))
            ->toThrow(AuthorizationException::class);
    });
});
