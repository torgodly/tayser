<?php

declare(strict_types=1);

use App\Actions\Catalog\CommitStock;
use App\Actions\Catalog\ReleaseStock;
use App\Actions\Catalog\ReserveStock;
use App\Actions\Catalog\ReserveStockItems;
use App\Data\Catalog\StockReservationLine;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\BranchStock;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Catalog;

beforeEach(function (): void {
    Storage::fake('local');
    $this->branch = Catalog::branch();
    $this->product = Catalog::product($this->branch, 5);
    $this->variant = Catalog::variant($this->product);
});

function stockRefusal(CatalogRefusalReason $reason): Closure
{
    return fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe($reason);
}

it('never releases or commits another order\'s reservation under a reference that reserved nothing (QA M5a)', function (string $action): void {
    ReserveStock::run($this->variant, $this->branch, 2, 'order_item:a');

    expect(fn () => $action::run($this->variant, $this->branch, 1, 'order_item:never'))->toThrow(stockRefusal(CatalogRefusalReason::NothingReserved))
        ->and(Catalog::stock($this->product, $this->branch)->reserved)->toBe(2);
})->with([ReleaseStock::class, CommitStock::class]);

it('releases or commits at most what the reference still holds (QA M5a)', function (): void {
    ReserveStock::run($this->variant, $this->branch, 2, 'order_item:a');
    ReserveStock::run($this->variant, $this->branch, 2, 'order_item:b');
    ReleaseStock::run($this->variant, $this->branch, 1, 'order_item:a');

    expect(fn () => CommitStock::run($this->variant, $this->branch, 2, 'order_item:a'))->toThrow(stockRefusal(CatalogRefusalReason::NothingReserved))
        ->and(CommitStock::run($this->variant, $this->branch, 1, 'order_item:a')->reserved)->toBe(2)
        ->and(fn () => ReleaseStock::run($this->variant, $this->branch, 3, 'order_item:b'))->toThrow(stockRefusal(CatalogRefusalReason::NothingReserved));
});

it('refuses to reserve again under a reference already released or committed, instead of a silent no-op (QA M5b)', function (string $close): void {
    ReserveStock::run($this->variant, $this->branch, 2, 'order_item:a');
    $close::run($this->variant, $this->branch, 2, 'order_item:a');

    expect(fn () => ReserveStock::run($this->variant, $this->branch, 2, 'order_item:a'))->toThrow(stockRefusal(CatalogRefusalReason::StockReferenceClosed))
        ->and(Catalog::stock($this->product, $this->branch)->reserved)->toBe(0)
        ->and(ReserveStock::run($this->variant, $this->branch, 2, 'order_item:a#2')->reserved)->toBe(2);
})->with([ReleaseStock::class, CommitStock::class]);

it('reserves a multi-item order all or nothing, locking rows in branch stock id order (QA M5)', function (): void {
    $second = ProductVariant::factory()->for($this->product)->create();
    $third = ProductVariant::factory()->for($this->product)->create();
    $rows = collect([
        Catalog::stock($this->product, $this->branch),
        BranchStock::factory()->for($second, 'variant')->for($this->branch)->create(['quantity' => 3]),
        BranchStock::factory()->for($third, 'variant')->for($this->branch)->create(['quantity' => 3]),
    ]);
    $locked = [];
    DB::listen(function ($query) use (&$locked): void {
        if (str_starts_with($query->sql, 'select * from "branch_stocks"') && str_contains($query->sql, '"product_variant_id" = ?')) {
            $locked[] = $query->bindings[0];
        }
    });

    $stocks = ReserveStockItems::run([
        new StockReservationLine($third, $this->branch, 1, 'order_item:3'),
        new StockReservationLine($this->variant, $this->branch, 2, 'order_item:1'),
        new StockReservationLine($second, $this->branch, 1, 'order_item:2'),
    ]);

    expect(collect($stocks)->pluck('id')->all())->toBe($rows->pluck('id')->sort()->values()->all())
        ->and(array_values(array_unique($locked)))->toBe([$this->variant->id, $second->id, $third->id])
        ->and(fn () => ReserveStockItems::run([
            new StockReservationLine($this->variant, $this->branch, 1, 'order_item:4'),
            new StockReservationLine($second, $this->branch, 5, 'order_item:5'),
        ]))->toThrow(stockRefusal(CatalogRefusalReason::InsufficientStock))
        ->and(StockMovement::query()->whereIn('reference', ['order_item:4', 'order_item:5'])->count())->toBe(0);
});
