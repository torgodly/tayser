<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Catalog\BannerStatus;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\ProductQuestionStatus;
use App\Enums\Plans\PlanDuration;
use App\Models\Banner;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\Published;
use Database\Seeders\Concerns\DrawsDemoProductImages;
use Database\Seeders\Concerns\SeedsDemoProductImport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Local demo catalog matching the Figma examples: Tayser's categories (one cash-only), الريادة
 * للإلكترونيات's products (سامسونج A55 at 3,750.00 on installments and 3,600.00 cash, i.e.
 * 4,500.00 = 12 × 375.00 for the customer), stock per branch, a bundle, an answered question
 * and a home banner, plus دار الأناقة's watch (2,000.00 cash). Idempotent; called by DemoSeeder after the organizations exist.
 */
class CatalogDemoSeeder extends Seeder
{
    use DrawsDemoProductImages;
    use SeedsDemoProductImport;

    /** @var list<array{string, string, bool}> */
    private const array CATEGORIES = [
        ['هواتف', 'Phones', true], ['سماعات وإكسسوارات', 'Audio & accessories', true],
        ['مكيفات', 'Air conditioners', true], ['بطاقات شحن', 'Top-up cards', false],
        ['أجهزة منزلية', 'Home appliances', true], ['لابتوبات', 'Laptops', true], ['شاشات', 'TVs', true],
    ];

    /** @var list<array{string, string, string, int, int, list<array<string, string>>, array<string, int>}> */
    private const array PRODUCTS = [
        ['سامسونج Galaxy A55', 'SM-A556', 'هواتف', 3_750_000, 3_600_000, [['السعة' => '256GB', 'اللون' => 'أسود'], ['السعة' => '128GB', 'اللون' => 'أخضر']], ['فرع قرجي' => 6, 'فرع الظهرة' => 2]],
        ['سماعات JBL Tune 520', 'JBL-T520', 'سماعات وإكسسوارات', 320_000, 300_000, [[]], ['فرع قرجي' => 14, 'فرع الظهرة' => 1]],
        ['آيفون 15 · 128GB', 'IP15-128', 'هواتف', 5_850_000, 5_600_000, [[]], ['فرع قرجي' => 0, 'فرع الظهرة' => 0]],
        ['شاحن أنكر 30 واط', 'ANK-30W', 'سماعات وإكسسوارات', 95_000, 90_000, [[]], ['فرع قرجي' => 40, 'فرع الظهرة' => 25]],
        ['مكيف جري 18000 وحدة', 'GREE-18K', 'مكيفات', 2_900_000, 2_750_000, [[]], ['فرع قرجي' => 3]],
        // The MW-3 orders examples (4147:60894, 4148:53626 …): the Samsung washer sells out at قرجي (OrderDemoSeeder) while
        // فرع الظهرة still has two; the LG 420 fridge and Gree cooler are refused as sold out.
        ['غسالة سامسونج 9 كيلو', 'SAM-WW90', 'أجهزة منزلية', 2_375_000, 2_250_000, [[]], ['فرع قرجي' => 4, 'فرع الظهرة' => 2]],
        ['ثلاجة LG 18 قدم', 'LG-GN-B4', 'أجهزة منزلية', 3_250_000, 3_100_000, [[]], ['فرع قرجي' => 3, 'فرع الظهرة' => 1]],
        ['ثلاجة LG 420 لتر', 'LG-GN-420', 'أجهزة منزلية', 3_250_000, 3_100_000, [[]], ['فرع قرجي' => 2]],
        ['لابتوب Lenovo IdeaPad 3', 'LN-5I-16', 'لابتوبات', 2_400_000, 2_300_000, [[]], ['فرع قرجي' => 5]],
        ['تلفزيون TCL 55', 'TC-55Q', 'شاشات', 3_600_000, 3_450_000, [[]], ['فرع قرجي' => 3, 'فرع الظهرة' => 2]],
        ['مكيف Gree 18000', 'GR-18-HC', 'مكيفات', 2_100_000, 2_000_000, [[]], ['فرع قرجي' => 22]],
        ['سامسونج Galaxy S24', 'SM-S921', 'هواتف', 4_200_000, 4_000_000, [['السعة' => '256GB']], ['فرع قرجي' => 9]],
        // The MW-2 list states (4103:41324): a silver washer with variant options, a cash-only gift card the store hides.
        ['غسالة LG 9 كيلو', 'LG-F4R5', 'أجهزة منزلية', 2_375_000, 2_250_000, [['اللون' => 'فضي']], ['فرع قرجي' => 16, 'فرع الظهرة' => 3]],
        ['بطاقات هدايا مسبقة الدفع', 'VP-200', 'بطاقات شحن', 0, 180_000, [[]], ['فرع قرجي' => 40]],
        // The merchant home's other best sellers (MW-1.0 4103:40202 «الأكثر طلباً»; MerchantHomeDemoSeeder).
        ['ساعة Galaxy Watch6', 'SM-R940', 'سماعات وإكسسوارات', 1_150_000, 1_100_000, [[]], ['فرع قرجي' => 20, 'فرع الظهرة' => 6]],
        ['لابتوب HP Pavilion', 'HP-PAV15', 'لابتوبات', 3_300_000, 3_150_000, [[]], ['فرع قرجي' => 20, 'فرع الظهرة' => 6]],
    ];

    /** The demo picture of each product (DrawsDemoProductImages). */
    private const array KINDS = [
        'سامسونج Galaxy A55' => 'phone', 'سماعات JBL Tune 520' => 'headphones', 'آيفون 15 · 128GB' => 'phone',
        'شاحن أنكر 30 واط' => 'charger', 'مكيف جري 18000 وحدة' => 'ac', 'غسالة سامسونج 9 كيلو' => 'washer',
        'ثلاجة LG 18 قدم' => 'fridge', 'ثلاجة LG 420 لتر' => 'fridge', 'لابتوب Lenovo IdeaPad 3' => 'laptop',
        'تلفزيون TCL 55' => 'screen', 'مكيف Gree 18000' => 'ac', 'سامسونج Galaxy S24' => 'phone',
        'غسالة LG 9 كيلو' => 'washer', 'بطاقات هدايا مسبقة الدفع' => 'card', 'ساعة كاسيو إديفيس' => 'watch',
        'هاتف نوكيا 105' => 'phone', 'ساعة Galaxy Watch6' => 'watch', 'لابتوب HP Pavilion' => 'laptop',
    ];

    /** @var array{string, string, string, int, int, list<array<string, string>>, array<string, int>} */
    private const array ANAQA_WATCH = ['ساعة كاسيو إديفيس', 'CAS-EDF', 'سماعات وإكسسوارات', 2_100_000, 2_000_000, [[]], ['فرع بنغازي' => 10]];

    public function run(): void
    {
        foreach (self::CATEGORIES as [$nameAr, $nameEn, $installments]) {
            Category::query()->firstOrCreate(['name_ar' => $nameAr], [
                'name_en' => $nameEn, 'installments_allowed' => $installments, 'cash_allowed' => true,
            ]);
        }

        $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();

        if ($riyada === null) {
            return;
        }

        $riyada->forceFill([
            'offered_plan_months' => PlanDuration::cases(), 'min_installment_amount' => 30_000, 'max_installment_amount' => 3_000_000,
        ])->save();

        $products = collect(self::PRODUCTS)->map(fn (array $row): Product => $this->product($riyada, $this->category($row[2]), $row));

        $this->draft($riyada, $this->category('مكيفات'), 'مكيف شارب 12000 وحدة', null);
        $this->draft($riyada, $this->category('سماعات وإكسسوارات'), 'سماعات سوني WH-CH520', 'headphones');
        $this->states($riyada, $products->keyBy('name'));
        $this->bundle($riyada, [$products[0], $products[1]]);
        $this->question($products[0]);
        $this->banner($this->category('مكيفات'));
        $this->seedDemoImport($riyada);
        $this->anaqa();
    }

    /**
     * دار الأناقة's watch, whose September cash sales BillingDemoSeeder replays.
     */
    private function anaqa(): void
    {
        $anaqa = Merchant::query()->where('trade_name', 'دار الأناقة')->first();

        if ($anaqa !== null) {
            $this->product($anaqa, $this->category('سماعات وإكسسوارات'), self::ANAQA_WATCH);
        }
    }

    private function category(string $nameAr): Category
    {
        return Category::query()->where('name_ar', $nameAr)->firstOrFail();
    }

    /**
     * @param  array{string, string, string, int, int, list<array<string, string>>, array<string, int>}  $row
     */
    private function product(Merchant $merchant, Category $category, array $row): Product
    {
        [$name, $sku, , $installment, $cash, $variants, $stock] = $row;
        $product = $merchant->products()->firstOrNew(['name' => $name]);
        $product->fill([
            'sku' => $sku, 'merchant_installment_amount' => $installment === 0 ? null : $installment, 'merchant_cash_amount' => $cash,
            'allowed_plan_months' => PlanDuration::cases(), 'description' => "{$name} · ضمان سنة من الوكيل",
        ])->forceFill(['status' => Published::class, 'published_at' => now(), 'last_edited_at' => now()]);
        $product->category()->associate($category)->save();

        foreach ($variants as $position => $options) {
            $variant = $product->variants()->firstOrCreate(['position' => $position], ['options' => $options]);

            foreach ($stock as $branchName => $quantity) {
                $branch = Branch::query()->whereBelongsTo($merchant)->where('name', $branchName)->first();

                if ($branch !== null && ! BranchStock::query()->whereBelongsTo($variant, 'variant')->whereBelongsTo($branch)->exists()) {
                    $row = new BranchStock(['quantity' => $quantity]);
                    $row->variant()->associate($variant);
                    $row->branch()->associate($branch)->save();
                }
            }
        }

        $this->attachDemoImage($product, self::KINDS[$name] ?? 'charger');

        return $product;
    }

    /**
     * A draft, with a picture (ready for the bulk «نشر») or without one (the review asks for it).
     */
    private function draft(Merchant $merchant, Category $category, string $name, ?string $kind): void
    {
        $draft = $merchant->products()->firstOrNew(['name' => $name]);
        $draft->fill(['merchant_installment_amount' => 2_100_000, 'merchant_cash_amount' => 2_000_000, 'allowed_plan_months' => PlanDuration::cases()])
            ->forceFill(['status' => Draft::class]);
        $draft->category()->associate($category)->save();
        $draft->variants()->firstOrCreate(['position' => 0], ['options' => []]);

        if ($kind !== null) {
            $this->attachDemoImage($draft, $kind);
        }
    }

    /**
     * The list's other states (MW-2.0): a price changed today («معدّل اليوم · كان …»), a product the
     * store hid («مخفي») and an archived one («مؤرشف», restorable from its row).
     *
     * @param  Collection<string, Product>  $products
     */
    private function states(Merchant $merchant, Collection $products): void
    {
        $products->get('سامسونج Galaxy S24')?->forceFill(['price_changed_at' => now(), 'previous_installment_amount' => 3_900_000, 'previous_cash_amount' => 3_700_000])->save();
        $products->get('بطاقات هدايا مسبقة الدفع')?->forceFill(['hidden_by_merchant_at' => now()])->save();

        $archived = $this->product($merchant, $this->category('هواتف'), ['هاتف نوكيا 105', 'NK-105', 'هواتف', 250_000, 240_000, [[]], ['فرع قرجي' => 3]]);
        $archived->forceFill(['status' => Archived::class, 'archived_at' => now()])->save();
    }

    /**
     * @param  list<Product>  $products
     */
    private function bundle(Merchant $merchant, array $products): void
    {
        $bundle = $merchant->bundles()->firstOrNew(['name' => 'باقة A55 مع سماعة JBL']);
        $bundle->fill([
            'merchant_installment_amount' => 3_950_000, 'merchant_cash_amount' => 3_800_000,
            'plan_months' => [PlanDuration::SixMonths, PlanDuration::TwelveMonths], 'status' => BundleStatus::Active,
        ])->save();
        $bundle->products()->sync(array_map(fn (Product $product): int => $product->id, $products));
    }

    private function question(Product $product): void
    {
        $owner = User::query()->where('organization_type', 'merchant')->where('organization_id', $product->merchant_id)->first();

        if ($owner === null || $product->questions()->exists()) {
            return;
        }

        $question = $product->questions()->make([
            'asker_display_name' => 'سالم و.', 'question' => 'هل الجهاز يدعم شريحتين؟',
            'answer' => 'نعم، يدعم شريحتين وذاكرة خارجية.', 'answered_at' => now(), 'status' => ProductQuestionStatus::Published,
        ]);
        $question->forceFill(['asker_type' => 'user', 'asker_id' => $owner->id]);
        $question->answeredBy()->associate($owner)->save();
    }

    private function banner(Category $target): void
    {
        $content = User::query()->where('phone', '+218911000006')->first();

        if ($content === null || Banner::query()->where('title', 'دفّي بيتك بالتقسيط')->exists()) {
            return;
        }

        $banner = new Banner([
            'title' => 'دفّي بيتك بالتقسيط', 'starts_at' => now()->startOfMonth(), 'ends_at' => now()->endOfMonth(),
            'status' => BannerStatus::Published, 'published_at' => now(),
        ]);
        $banner->target()->associate($target);
        $banner->createdBy()->associate($content);
        $banner->lastEditedBy()->associate($content)->save();
    }
}
