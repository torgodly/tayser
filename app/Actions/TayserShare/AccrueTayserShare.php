<?php

declare(strict_types=1);

namespace App\Actions\TayserShare;

use App\Actions\Ledger\PostLedgerEvent;
use App\Data\TayserShare\ShareAccrualData;
use App\Enums\Ledger\SaleType;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use App\Support\Money\Rate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Accrues Tayser's share and posts it to the merchant's and Tayser's books (rules.md R5.1–R5.3):
 * a transferred installment × p/(1+p), or a delivered cash sale × (p/2)/(1+p/2), rounded half-up
 * to the dirham. Called by the transfer and delivery domains; one accrual per source, so calling
 * it again with the same terms returns the existing accrual and posts nothing; different terms throw.
 */
class AccrueTayserShare
{
    use AsAction;

    public function handle(ShareAccrualData $data): ShareAccrual
    {
        if (! $data->baseAmount->isGreaterThan(Lyd::zero())) {
            throw new InvalidArgumentException('Only a positive amount accrues a share.');
        }

        $existing = $this->accrued($data);

        if ($existing !== null) {
            return $this->replayed($existing, $data);
        }

        try {
            return DB::transaction(function () use ($data): ShareAccrual {
                $accrual = $this->record($data);
                PostLedgerEvent::run(LedgerPostings::shareAccrued($accrual, $data->merchant, TayserOrganization::current()));

                return $accrual;
            });
        } catch (UniqueConstraintViolationException $lostRace) {
            $winner = $this->accrued($data) ?? throw $lostRace;

            return $this->replayed($winner, $data);
        }
    }

    private function record(ShareAccrualData $data): ShareAccrual
    {
        $p = Rate::ofBasisPoints($data->rateBps);
        $share = $data->baseAmount->shareAt($data->saleType === SaleType::Installment ? $p : $p->half());

        $accrual = $data->merchant->shareAccruals()->make([
            'sale_type' => $data->saleType,
            'base_amount' => $data->baseAmount->dirham(),
            'rate_bps' => $data->rateBps,
            'share_amount' => $share->dirham(),
            'accrued_at' => $data->at->utc(),
            'accrued_on' => $data->at->setTimezone((string) config('app.display_timezone'))->toDateString(),
        ]);
        $accrual->source()->associate($data->source)->save();

        return $accrual;
    }

    /**
     * A replay must carry the same terms as the accrual already recorded for its source; anything
     * else is a bug in the caller, never a silent no-op (like PostJournalEntry).
     */
    private function replayed(ShareAccrual $existing, ShareAccrualData $data): ShareAccrual
    {
        $same = $existing->merchant_id === $data->merchant->id
            && $existing->sale_type === $data->saleType
            && $existing->base_amount === $data->baseAmount->dirham()
            && $existing->rate_bps === $data->rateBps;

        return $same ? $existing : throw new LogicException('A share with different terms was already accrued for this source.');
    }

    private function accrued(ShareAccrualData $data): ?ShareAccrual
    {
        return ShareAccrual::query()->whereMorphedTo('source', $data->source)->first();
    }
}
