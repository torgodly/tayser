<?php

declare(strict_types=1);

use App\Actions\Customers\ListCustomers;
use App\Data\Customers\CustomerListCriteria;
use App\Enums\Identity\BankRole;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('searches case-insensitively and matches % and _ literally, on every database (QA nit)', function (): void {
    $merchant = Merchant::factory()->create();
    Product::factory()->for($merchant)->create(['name' => 'سماعات JBL Tune', 'sku' => 'JBL-100']);
    Product::factory()->for($merchant)->create(['name' => 'خصم 50% على الشاحن', 'sku' => 'CHG_1']);
    Product::factory()->for($merchant)->create(['name' => 'شاحن 500 واط', 'sku' => 'CHGX1']);

    $names = fn (string $term): array => Product::query()->matching($term)->orderBy('id')->pluck('name')->all();

    expect($names('jbl'))->toBe(['سماعات JBL Tune'])
        ->and($names('jbl-100'))->toBe(['سماعات JBL Tune'])
        ->and($names('50%'))->toBe(['خصم 50% على الشاحن'])
        ->and($names('chg_'))->toBe(['خصم 50% على الشاحن'])
        ->and($names('%'))->toBe(['خصم 50% على الشاحن']);
});

it('finds customers by part of the name whatever the case (QA nit)', function (): void {
    $bank = Bank::factory()->create();
    Customer::factory()->active($bank)->create(['name' => 'Salem Al-Warfalli']);
    Customer::factory()->active($bank)->create(['name' => 'Ali 100%']);

    $found = ListCustomers::run(staffMember(BankRole::Manager, $bank), new CustomerListCriteria(search: 'salem'));

    expect(collect($found->items())->pluck('name')->all())->toBe(['Salem Al-Warfalli']);
});

it('indexes the customer feed and the merchant list (QA L6)', function (): void {
    $columns = collect(Schema::getIndexes('products'))->pluck('columns')->all();

    expect($columns)->toContain(['status', 'published_at'], ['merchant_id', 'updated_at'])
        ->and(collect(Schema::getIndexes('stock_movements'))->pluck('columns')->all())->toContain(['branch_stock_id', 'reference']);
});

it('refuses a minimum installment above the maximum in the database, both still optional (QA nit)', function (): void {
    $merchant = Merchant::factory()->create(['min_installment_amount' => null, 'max_installment_amount' => 500_000]);
    $merchant->forceFill(['min_installment_amount' => 500_000])->save();

    expect(fn () => DB::transaction(fn () => $merchant->forceFill(['min_installment_amount' => 500_001])->save()))->toThrow(QueryException::class)
        ->and($merchant->refresh()->min_installment_amount)->toBe(500_000);
});
