<?php

declare(strict_types=1);

use App\Actions\Catalog\ListCustomerProducts;
use App\Actions\Catalog\ShowCustomerProduct;
use App\Data\Catalog\CustomerProductView;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\CashPurchaseMode;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Catalog;

beforeEach(fn () => Storage::fake('local'));

/**
 * @return list<string>
 */
function customerPayloadKeys(mixed $value, string $prefix = ''): array
{
    if (! is_array($value)) {
        return [];
    }

    $keys = [];

    foreach ($value as $key => $child) {
        $keys[] = (string) $key;
        $keys = [...$keys, ...customerPayloadKeys($child, "{$prefix}{$key}.")];
    }

    return $keys;
}

describe('customer-facing data never leaks merchant pricing (docs/domain.md §8.2)', function (): void {
    it('carries no rate, merchant price, cost, compare-at or stock count anywhere in the payload', function (): void {
        Catalog::cash(CashPurchaseMode::All);
        $branch = Catalog::branch(Merchant::factory()->create(['rate_bps' => 2000]));
        $product = Catalog::product($branch, attributes: ['compare_at_amount' => 4_100_000, 'cost_amount' => 3_000_000, 'delivery_fee_amount' => 20_000]);

        $payload = ShowCustomerProduct::run($product->public_id)->toArray();
        $json = (string) json_encode($payload);
        $keys = customerPayloadKeys($payload);

        foreach (['rate_bps', 'rate', 'merchant_installment_amount', 'merchant_cash_amount', 'cost_amount', 'compare_at_amount', 'quantity', 'reserved', 'id', 'merchant_id', 'share'] as $forbidden) {
            expect($keys)->not->toContain($forbidden);
        }

        // The merchant's own figures (3,750.000 / 3,600.000 / 3,000.000 / 4,100.000 / 2000 bps) appear nowhere.
        foreach (['3750000', '3600000', '3000000', '4100000', '2000'] as $merchantFigure) {
            expect($json)->not->toContain($merchantFigure);
        }

        expect($payload['quote']['installment_price'])->toBe(4_500_000)
            ->and($payload['quote']['cash_price'])->toBe(3_960_000)
            ->and($payload['merchant'])->toBe(['public_id' => $branch->merchant->public_id, 'name' => $branch->merchant->trade_name]);
    });

    it('hides the merchant price columns when a product model is serialized by mistake', function (): void {
        $product = Catalog::product(Catalog::branch());

        expect($product->toArray())->not->toHaveKeys(['merchant_installment_amount', 'merchant_cash_amount', 'cost_amount', 'compare_at_amount'])
            ->and(Catalog::variant($product)->toArray())->not->toHaveKeys(['merchant_installment_amount', 'merchant_cash_amount']);
    });
});

describe('visibility', function (): void {
    it('lists only published, unhidden products of active stores in active categories', function (): void {
        $branch = Catalog::branch();
        $visible = Catalog::product($branch);
        Catalog::product($branch, attributes: ['hidden_by_tayser_at' => now(), 'hidden_reason' => 'بلاغ سعر']);
        Product::factory()->for($branch->merchant)->create();
        Product::factory()->archived()->for($branch->merchant)->create();
        Catalog::product($branch, category: Category::factory()->inactive()->create());
        Catalog::product(Catalog::branch(Merchant::factory()->suspended()->create()));

        $listed = ListCustomerProducts::run()->getCollection()->map(fn (CustomerProductView $view): string => $view->product->public_id);

        expect($listed->all())->toBe([$visible->public_id]);
    });

    it('drops a cash-only category from the app while cash is off, and shows it once cash opens', function (): void {
        $branch = Catalog::branch(Merchant::factory()->cashEnabled()->create());
        $cashOnly = Catalog::product($branch, category: Category::factory()->cashOnly()->create());
        $ids = fn (): array => ListCustomerProducts::run()->getCollection()->map(fn (CustomerProductView $view): string => $view->product->public_id)->all();

        expect($ids())->toBe([]);

        Catalog::cash(CashPurchaseMode::SelectedMerchants);
        expect($ids())->toBe([$cashOnly->public_id]);

        Catalog::cash(CashPurchaseMode::All);
        expect($ids())->toBe([$cashOnly->public_id]);
    });

    it('refuses a product page the customer may not see', function (): void {
        $hidden = Catalog::product(Catalog::branch(), attributes: ['hidden_by_tayser_at' => now(), 'hidden_reason' => 'مضلل']);

        expect(fn () => ShowCustomerProduct::run($hidden->public_id))
            ->toThrow(fn (CatalogRefusal $refusal) => expect($refusal->reason)->toBe(CatalogRefusalReason::ProductNotVisible));
    });

    it('filters by category and search, and is empty when nothing matches', function (): void {
        $branch = Catalog::branch();
        $phones = Category::factory()->create();
        $phone = Catalog::product($branch, attributes: ['name' => 'سامسونج A55'], category: $phones);
        Catalog::product($branch, attributes: ['name' => 'سماعات JBL']);

        expect(ListCustomerProducts::run($phones)->total())->toBe(1)
            ->and(ListCustomerProducts::run(search: 'A55')->getCollection()->first()?->product->is($phone))->toBeTrue()
            ->and(ListCustomerProducts::run(search: 'آيفون 15 برو')->total())->toBe(0);
    });

    it('reports stock per variant without counts', function (): void {
        $soldOut = Catalog::product(Catalog::branch(), quantity: 0);

        expect(ShowCustomerProduct::run($soldOut->public_id)->toArray())->toMatchArray(['in_stock' => false]);
    });
});

it('lists products in a fixed number of queries', function (): void {
    $branch = Catalog::branch();
    Catalog::product($branch);
    ListCustomerProducts::run();

    DB::enableQueryLog();
    ListCustomerProducts::run();
    $few = count(DB::getQueryLog());

    foreach (range(1, 5) as $ignored) {
        Catalog::product(Catalog::branch());
    }

    DB::flushQueryLog();
    $page = ListCustomerProducts::run();
    $page->getCollection()->each(fn (CustomerProductView $view): array => $view->toArray());

    expect($page->total())->toBe(6)->and(count(DB::getQueryLog()))->toBe($few);
});
