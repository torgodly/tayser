<?php

declare(strict_types=1);

namespace App\Actions\TayserShare;

use App\Contracts\TayserShare\ShareCharges;
use App\Contracts\TayserShare\SharePayments;
use App\Data\Ledger\LedgerFigure;
use App\Data\Ledger\LedgerPeriod;
use App\Data\TayserShare\MerchantShareStatement;
use App\Data\TayserShare\ShareChargeMonth;
use App\Enums\Ledger\LedgerAccountCode;
use App\Enums\Ledger\LedgerEventType;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Money\Lyd;
use App\Support\TayserShare\LedgerSharePayments;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant's monthly Tayser-share statement (MW-7.0, A-7.0/A-7.1): the month's charges, and
 * every payment made before `asOf` applied to the oldest charges first. Visible to the merchant's
 * finance staff and to Tayser finance.
 */
class BuildMerchantShareStatement
{
    use AsAction;

    public function __construct(private ShareCharges $charges, private SharePayments $payments) {}

    public function handle(User $actor, Merchant $merchant, CarbonImmutable $month, ?CarbonImmutable $asOf = null): MerchantShareStatement
    {
        Gate::forUser($actor)->authorize('viewStatement', [ShareAccrual::class, $merchant]);

        $monthStart = LedgerPeriod::monthStart($month);
        $unallocated = $this->payments->paidBefore($merchant, $asOf ?? CarbonImmutable::now());
        $current = ShareChargeMonth::empty($monthStart);
        $overdue = Lyd::zero();
        $paid = Lyd::zero();

        foreach ($this->charges->monthlyUpTo($merchant, $monthStart) as $charge) {
            $applied = $this->smaller($charge->total(), $unallocated);
            $unallocated = $unallocated->minus($applied);

            if ($charge->month->equalTo($monthStart)) {
                [$current, $paid] = [$charge, $applied];
            } else {
                $overdue = $overdue->plus($charge->total()->minus($applied));
            }
        }

        $tayser = TayserOrganization::current();

        return new MerchantShareStatement(
            merchant: $merchant,
            month: $monthStart,
            charges: $current,
            paid: $paid,
            overdueFromPreviousMonths: $overdue,
            unappliedCredit: $unallocated->isNegative() ? Lyd::zero() : $unallocated,
            dueFigure: $this->dueFigure($actor, $merchant, $tayser, LedgerPeriod::month($monthStart)),
            paidFigure: $this->paidFigure($actor, $merchant, $tayser, LedgerPeriod::before($asOf ?? CarbonImmutable::now())),
        );
    }

    private function smaller(Lyd $charge, Lyd $available): Lyd
    {
        if ($available->isNegative()) {
            return Lyd::zero();
        }

        return $charge->isGreaterThan($available) ? $available : $charge;
    }

    /**
     * The viewer's own book: the merchant traces its accrued payable, Tayser its unbilled receivable.
     */
    private function dueFigure(User $actor, Merchant $merchant, TayserOrganization $tayser, LedgerPeriod $period): LedgerFigure
    {
        return $actor->belongsToOrganization($merchant)
            ? new LedgerFigure($merchant, [LedgerAccountCode::AccruedTayserShare], $period, $tayser, [LedgerEventType::ShareAccrued])
            : new LedgerFigure($tayser, [LedgerAccountCode::UnbilledShareReceivable], $period, $merchant, [LedgerEventType::ShareAccrued]);
    }

    private function paidFigure(User $actor, Merchant $merchant, TayserOrganization $tayser, LedgerPeriod $period): LedgerFigure
    {
        return $actor->belongsToOrganization($merchant)
            ? new LedgerFigure($merchant, [LedgerAccountCode::TayserSharePayable], $period, $tayser, [LedgerEventType::MerchantPaymentRecorded])
            : LedgerSharePayments::figure($merchant, $tayser, $period);
    }
}
