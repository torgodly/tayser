<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Models\Installment;
use App\Models\Merchant;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The month «الأقساط» opens on (MW-6.0): the one the bank deducts now or deducted last, that is the latest month with
 * a deduction attempt (never after this month), else this month.
 */
class FindCollectionMonth
{
    use AsAction;

    public function handle(Merchant $merchant): CarbonImmutable
    {
        $latest = Installment::query()->ofMerchant($merchant)->whereHas('deductionAttempts')->max('due_month');
        $today = DeductionCalendar::monthOf(now());

        return $latest === null ? $today : DeductionCalendar::month(CarbonImmutable::parse((string) $latest))->min($today);
    }
}
