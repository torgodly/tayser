<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\ProfitAndLoss;
use App\Enums\Billing\BillingRefusalReason;
use App\Exceptions\Billing\BillingRefused;
use App\Models\Contracts\CollectedInstallment;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\ShareAccrual;
use App\Models\TayserInvoice;
use App\Models\User;
use App\Support\Billing\ProfitAndLossTally;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's profit and loss by category over a period of Tripoli days (MW-7.4 «الربح والخسارة»):
 * what was actually collected (the share accruals that were not reversed: transferred installments
 * and delivered cash sales), the cost of those goods from the cost price, Tayser's share and the
 * net. For the owner (merchant finance). Accruals are read in chunks of 500 with their sources,
 * order lines, products and categories eager loaded.
 */
class BuildMerchantProfitAndLoss
{
    use AsAction;

    public const int MAX_DAYS = 366;

    public function handle(User $actor, Merchant $merchant, CarbonImmutable $from, CarbonImmutable $until): ProfitAndLoss
    {
        Gate::forUser($actor)->authorize('viewProfitAndLoss', [TayserInvoice::class, $merchant]);

        if ($until->lessThan($from) || $from->diffInDays($until) > self::MAX_DAYS) {
            throw new BillingRefused(BillingRefusalReason::InvalidPeriod);
        }

        $tally = new ProfitAndLossTally;

        $merchant->shareAccruals()->notReversed()
            ->where('accrued_on', '>=', $from->toDateString())->where('accrued_on', '<', $until->addDay()->toDateString())
            ->with('source')->orderBy('id')
            ->chunkById(500, function (Collection $accruals) use ($tally): void {
                $this->loadLines($accruals);
                $accruals->each(fn (ShareAccrual $accrual) => $tally->add($accrual));
            });

        return new ProfitAndLoss($from, $until, $tally->lines());
    }

    /**
     * @param  Collection<int, ShareAccrual>  $accruals
     */
    private function loadLines(Collection $accruals): void
    {
        $accruals->pluck('source')->filter()->groupBy(fn (object $source): string => $source::class)
            ->each(function ($sources, string $class): void {
                $models = new Collection($sources->all());

                if ($class === Order::class) {
                    $models->load('items.variant.product.category');
                } elseif (is_subclass_of($class, CollectedInstallment::class)) {
                    $models->load($class::orderItemPath().'.variant.product.category');
                }
            });
    }
}
