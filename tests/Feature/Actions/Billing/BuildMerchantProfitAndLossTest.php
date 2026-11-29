<?php

declare(strict_types=1);

use App\Actions\Billing\BuildMerchantProfitAndLoss;
use App\Actions\TayserShare\ReverseShareAccrual;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\SaleType;
use App\Enums\Orders\OrderItemStatus;
use App\Exceptions\Billing\BillingRefused;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Tests\Support\Billing;
use Tests\Support\FakeCollectedInstallment;

beforeEach(function (): void {
    $this->billing = Billing::riyada();
    $this->branch = Branch::factory()->for($this->billing->merchant)->create();
    $this->phones = Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);
    $this->audio = Category::factory()->create(['name_ar' => 'صوتيات', 'name_en' => 'Audio']);
    $this->variant = fn (Category $category, ?int $cost): ProductVariant => ProductVariant::factory()
        ->for(Product::factory()->for($this->billing->merchant)->for($category)->create(['cost_amount' => $cost]))->create();
    $this->item = fn (Order $order, ProductVariant $variant, int $line, int $quantity = 1): OrderItem => OrderItem::factory()
        ->for($order)->for($variant, 'variant')->create(['line_amount' => $line, 'unit_amount' => intdiv($line, $quantity), 'quantity' => $quantity, 'status' => OrderItemStatus::Accepted]);
    $this->period = fn (): mixed => BuildMerchantProfitAndLoss::run($this->billing->owner, $this->billing->merchant, Billing::at('2026-11-01'), Billing::at('2026-11-30'));
});

it('splits a delivered cash order over its categories: revenue − cost − share = net (MW-7.4)', function (): void {
    $order = Order::factory()->cash()->delivered()->for($this->branch)->create(['total_amount' => 4_400_000]);
    ($this->item)($order, ($this->variant)($this->phones, 3_000_000), 3_960_000);
    ($this->item)($order, ($this->variant)($this->audio, 150_000), 440_000, 2); // cost 150.00 each
    ($this->item)($order, ($this->variant)($this->audio, 1), 1_000)->forceFill(['status' => OrderItemStatus::Rejected])->save();
    $this->billing->accrue(SaleType::Cash, '4,400.00', '2026-11-10 12:00', $order); // share 400.00

    $report = ($this->period)();
    [$phones, $audio] = $report->lines;

    expect($phones->category->is($this->phones))->toBeTrue()
        ->and($phones->revenue->format())->toBe('3,960.00 د.ل')
        ->and($phones->cost->format())->toBe('3,000.00 د.ل')
        ->and($phones->share->format())->toBe('360.00 د.ل')
        ->and($phones->net()->format())->toBe('600.00 د.ل')
        ->and($audio->revenue->format())->toBe('440.00 د.ل')
        ->and($audio->cost->format())->toBe('300.00 د.ل')
        ->and($audio->share->format())->toBe('40.00 د.ل')
        ->and($report->revenue()->format())->toBe('4,400.00 د.ل')
        ->and($report->net()->format())->toBe('700.00 د.ل')
        ->and($report->isApproximate())->toBeFalse();
});

it('counts a collected installment with its share of the line\'s cost', function (): void {
    $order = Order::factory()->delivered()->for($this->branch)->create();
    $item = ($this->item)($order, ($this->variant)($this->phones, 3_000_000), 4_500_000);
    $this->billing->accrue(SaleType::Installment, '375.00', '2026-11-05 10:00', FakeCollectedInstallment::of($item));

    $line = ($this->period)()->lines[0];

    expect($line->revenue->format())->toBe('375.00 د.ل')
        ->and($line->cost->format())->toBe('250.00 د.ل')
        ->and($line->share->format())->toBe('62.50 د.ل')
        ->and($line->net()->format())->toBe('62.50 د.ل');
});

it('is approximate when a product has no cost price («سعر تكلفة ناقص»)', function (): void {
    $order = Order::factory()->cash()->delivered()->for($this->branch)->create();
    ($this->item)($order, ($this->variant)($this->phones, null), 3_960_000);
    $this->billing->accrue(SaleType::Cash, '3,960.00', '2026-11-10 12:00', $order);

    $report = ($this->period)();

    expect($report->isApproximate())->toBeTrue()
        ->and($report->lines[0]->missingCostProducts)->toBe(1)
        ->and($report->cost()->isZero())->toBeTrue();
});

it('leaves out reversed shares and other periods, and keeps untraced sources apart', function (): void {
    $reversed = $this->billing->accrue(SaleType::Installment, '375.00', '2026-11-05 10:00');
    ReverseShareAccrual::run($reversed, 'أُرجع');
    $this->billing->accrue(SaleType::Installment, '375.00', '2026-10-31 10:00');
    $this->billing->accrue(SaleType::Installment, '600.00', '2026-11-30 22:00');

    $report = ($this->period)();

    expect($report->lines)->toHaveCount(1)
        ->and($report->lines[0]->category)->toBeNull()
        ->and($report->revenue()->format())->toBe('600.00 د.ل');
});

it('reads many sales in a fixed number of queries', function (): void {
    $sale = function (): void {
        $order = Order::factory()->cash()->delivered()->for($this->branch)->create();
        ($this->item)($order, ($this->variant)($this->phones, 3_000_000), 3_960_000);
        $this->billing->accrue(SaleType::Cash, '3,960.00', '2026-11-10 12:00', $order);
    };
    $sale();
    ($this->period)();
    DB::enableQueryLog();
    ($this->period)();
    $baseline = count(DB::getQueryLog());
    collect(range(1, 4))->each(fn () => $sale());
    DB::flushQueryLog();
    $report = ($this->period)();

    expect(count(DB::getQueryLog()))->toBe($baseline)
        ->and($report->revenue()->format())->toBe('19,800.00 د.ل');
});

it('is empty without collected sales, and refuses a bad period', function (): void {
    expect(($this->period)()->isEmpty())->toBeTrue()
        ->and(fn () => BuildMerchantProfitAndLoss::run($this->billing->owner, $this->billing->merchant, Billing::at('2026-11-30'), Billing::at('2026-11-01')))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::InvalidPeriod));
});

it('is the store\'s own: Tayser and other staff cannot read it', function (Closure $actor, int $status): void {
    expect(fn () => BuildMerchantProfitAndLoss::run($actor->call($this), $this->billing->merchant, Billing::at('2026-11-01'), Billing::at('2026-11-30')))
        ->toThrow(Billing::denied($status));
})->with([
    'Tayser finance' => [fn () => $this->billing->finance, 403],
    'a seller' => [fn () => staffMember(MerchantRole::Seller, $this->billing->merchant), 403],
    'another store\'s owner' => [fn () => staffMember(MerchantRole::Owner, Merchant::factory()->create()), 404],
]);
