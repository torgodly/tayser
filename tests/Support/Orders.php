<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Orders\ConfirmCheckout;
use App\Actions\Orders\StartCheckout;
use App\Data\Orders\CartLine;
use App\Data\Orders\CheckoutCart;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Checkout;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money\Lyd;

/**
 * Orders test data built through the real actions: a store at 20% with a branch and the rules'
 * products (سامسونج A55 → 4,500.00 = 12 × 375.00; سماعات → 384.00 = 12 × 32.00), an active
 * customer of 2,400.00 salary (792.00 a month), and checkouts confirmed with the texted code.
 */
final class Orders
{
    public static function branch(?Merchant $merchant = null): Branch
    {
        return Branch::factory()->for($merchant ?? Merchant::factory()->create(['trade_name' => 'الريادة للإلكترونيات']))->create(['name' => 'فرع قرجي']);
    }

    public static function phone(Branch $branch, int $quantity = 5, ?Category $category = null): ProductVariant
    {
        return self::product($branch, 'سامسونج Galaxy A55', 3_750_000, 3_600_000, $quantity, $category);
    }

    public static function headphones(Branch $branch, int $quantity = 10): ProductVariant
    {
        return self::product($branch, 'سماعات JBL', 320_000, 300_000, $quantity);
    }

    public static function product(Branch $branch, string $name, int $installment, int $cash, int $quantity, ?Category $category = null): ProductVariant
    {
        $product = Product::factory()->published()->withVariant($branch, $quantity)
            ->for($branch->merchant)->for($category ?? Category::factory()->create())
            ->create(['name' => $name, 'merchant_installment_amount' => $installment, 'merchant_cash_amount' => $cash]);

        return $product->variants()->firstOrFail();
    }

    public static function customer(int $salaryAmount = 2_400_000, int $existingDeductionsAmount = 0): Customer
    {
        return Customer::factory()->active(salaryAmount: $salaryAmount, existingDeductionsAmount: $existingDeductionsAmount)
            ->create(['name' => 'سالم الورفلي']);
    }

    /**
     * @param  list<array{ProductVariant, Branch}|array{ProductVariant, Branch, int}>  $lines
     * @param  array<int, PlanDuration>|null  $plans  defaults to 12 months for every store
     */
    public static function cart(array $lines, PaymentType $paymentType = PaymentType::Installment, ?array $plans = null, FulfilmentMethod $fulfilment = FulfilmentMethod::Pickup, ?string $address = null): CheckoutCart
    {
        $cartLines = array_map(function (array $line) use ($paymentType): CartLine {
            [$variant, $branch] = $line;
            $variant->load(['product.merchant', 'product.category']);
            $price = $paymentType === PaymentType::Installment ? self::installmentPrice($variant) : self::cashPrice($variant);

            return new CartLine($variant, $branch, $line[2] ?? 1, $price);
        }, $lines);

        $plans ??= collect($cartLines)->mapWithKeys(fn (CartLine $line): array => [$line->variant->product->merchant_id => PlanDuration::TwelveMonths])->all();

        return new CheckoutCart($paymentType, $cartLines, $plans, $fulfilment, $address);
    }

    /**
     * An active bundle of the variants' products at 4,000.00 (customer 4,800.00 = 12 × 400.00), on 6 or 12 months.
     */
    public static function bundle(Branch $branch, ProductVariant ...$variants): Bundle
    {
        $bundle = Bundle::factory()->active()->for($branch->merchant)->create(['name' => 'باقة الهاتف والسماعة', 'merchant_installment_amount' => 4_000_000]);
        $bundle->products()->attach(array_map(fn (ProductVariant $variant): int => $variant->product_id, $variants));

        return $bundle->load(['merchant', 'products.category']);
    }

    /**
     * A cart of one bundle line at the price the customer was shown.
     *
     * @param  list<ProductVariant>  $components
     */
    public static function bundleCart(Bundle $bundle, array $components, Branch $branch, int $quantity = 1, PaymentType $paymentType = PaymentType::Installment, PlanDuration $months = PlanDuration::TwelveMonths): CheckoutCart
    {
        $components = array_map(fn (ProductVariant $variant): ProductVariant => $variant->load(['product.merchant', 'product.category']), $components);
        $price = $paymentType === PaymentType::Installment
            ? $bundle->merchantInstallmentPrice()->withMarkup($bundle->merchant->rate())
            : ($bundle->merchantCashPrice() ?? Lyd::zero())->withMarkup($bundle->merchant->rate()->half());

        return new CheckoutCart($paymentType, [CartLine::forBundle($bundle, $components, $branch, $quantity, $price)], [$bundle->merchant_id => $months]);
    }

    public static function installmentPrice(ProductVariant $variant): Lyd
    {
        return Lyd::ofDirham((int) $variant->product->merchant_installment_amount)->withMarkup($variant->product->merchant->rate());
    }

    public static function cashPrice(ProductVariant $variant): Lyd
    {
        return Lyd::ofDirham((int) $variant->product->merchant_cash_amount)->withMarkup($variant->product->merchant->rate()->half());
    }

    public static function checkout(Customer $customer, CheckoutCart $cart): Checkout
    {
        $checkout = StartCheckout::run($customer, $cart);

        return ConfirmCheckout::run($customer, $checkout, lastSmsCode($customer->phone->formatE164()));
    }

    /**
     * A confirmed single-store installment order for the variants at the branch.
     */
    public static function place(Customer $customer, Branch $branch, ProductVariant ...$variants): Order
    {
        $checkout = self::checkout($customer, self::cart(array_map(fn (ProductVariant $variant): array => [$variant, $branch], $variants)));

        return $checkout->orders()->sole();
    }

    public static function stock(ProductVariant $variant, Branch $branch): BranchStock
    {
        return BranchStock::query()->whereBelongsTo($variant, 'variant')->whereBelongsTo($branch)->firstOrFail();
    }
}
