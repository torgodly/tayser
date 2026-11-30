<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Catalog\SetBranchStock;
use App\Enums\Catalog\StockLevel;
use App\Enums\Identity\MerchantRole;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Merchant;
use App\Models\User;
use App\States\Catalog\ProductStatus\Published;

/**
 * The stock around the merchant home's month of sales (MerchantHomeDemoSeeder), set through SetBranchStock as the
 * owner would: enough at the branch before the sales are handed over, then put back to what each row had left before
 * (the MW-2 and MW-3 stock states stay as CatalogDemoSeeder and OrderDemoSeeder leave them), except the Galaxy A55,
 * left with 2 beside its reservations (MW-1.0 «منتج قارب على النفاد»: «بقيت قطعتان، والطلبات المحجوزة 3»). Rows
 * not available at a branch (OrderDemoSeeder's sold-out washer) are not touched.
 */
final class MerchantHomeDemoStock
{
    public const string RUNNING_LOW = 'سامسونج Galaxy A55';

    private const int FILLED = 400;

    private readonly User $owner;

    /** @var array<int, int> what each filled row had available before, by row id */
    private array $before = [];

    public function __construct(private readonly Merchant $merchant)
    {
        $this->owner = User::query()->whereMorphedTo('organization', $merchant)->holdingStaffRole([MerchantRole::Owner])->firstOrFail();
    }

    public function fill(Branch $branch): void
    {
        foreach ($this->rows() as $row) {
            if ($row->branch_id === $branch->id && $row->is_available) {
                $this->before[$row->id] = max(0, $row->quantity - $row->reserved);
                SetBranchStock::run($this->owner, $row->variant, $branch, $row->reserved + self::FILLED);
            }
        }
    }

    public function settle(Branch $branch): void
    {
        foreach ($this->rows() as $row) {
            if (! isset($this->before[$row->id])) {
                continue;
            }

            $available = $row->variant->product->name === self::RUNNING_LOW && $row->variant->position === 0
                ? StockLevel::LOW_THRESHOLD - 1
                : $this->before[$row->id];
            SetBranchStock::run($this->owner, $row->variant, $branch, $row->reserved + $available);
        }
    }

    /**
     * @return iterable<BranchStock>
     */
    private function rows(): iterable
    {
        return BranchStock::query()->with(['variant.product.merchant', 'variant.product.category', 'branch'])
            ->whereHas('variant.product', fn ($product) => $product->whereBelongsTo($this->merchant)->whereState('status', Published::class))->orderBy('id')->get();
    }
}
