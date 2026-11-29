<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Models\Bank;
use App\Models\Installment;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Transfers\MerchantTransferStatus\MerchantTransferStatus;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Transfers\TransferPause;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Builds the bank's monthly transfers for a deduction month (Changelog 3.2, B-6.1): one per
 * merchant, of the installments actually deducted by that month and not yet transferred, for the
 * bank's transfer day. Installments deducted after a transfer was paid wait for the next one. A
 * merchant whose account is not payable gets a paused transfer with its reason (GS8-02).
 * Idempotent: re-running adds only newly deducted installments and refreshes every pause.
 */
class PrepareMerchantTransfers
{
    use AsAction;

    public function __construct(private readonly TransferPause $pause) {}

    /**
     * @return Collection<int, MerchantTransfer> the month's open transfers
     */
    public function handle(Bank $bank, CarbonImmutable $month): Collection
    {
        $month = DeductionCalendar::month($month);
        $merchants = Merchant::query()
            ->whereHas('installmentPlans', fn (Builder $plan) => $plan->whereBelongsTo($bank)
                ->whereHas('installments', fn (Builder $installment) => $this->eligible($installment, $month)))
            ->get();

        foreach ($merchants as $merchant) {
            try {
                DB::transaction(fn (): MerchantTransfer => $this->prepare($bank, $merchant, $month));
            } catch (UniqueConstraintViolationException) {
                // A concurrent run created the month's transfer first: re-read it and carry on (L1).
                DB::transaction(fn (): MerchantTransfer => $this->prepare($bank, $merchant, $month));
            }
        }

        return $bank->merchantTransfers()->with(['merchant', 'bank'])->whereDate('month', $month->toDateString())
            ->whereIn('status', MerchantTransferStatus::openValues())->get()
            ->map(fn (MerchantTransfer $transfer): MerchantTransfer => $this->pause->refresh($transfer));
    }

    private function prepare(Bank $bank, Merchant $merchant, CarbonImmutable $month): MerchantTransfer
    {
        $transfer = $bank->merchantTransfers()->whereBelongsTo($merchant)->whereDate('month', $month->toDateString())->first()
            ?? $bank->merchantTransfers()->make(['month' => $month->toDateString(), 'scheduled_on' => DeductionCalendar::transferDate($bank, $month)->toDateString()]);

        if (! $transfer->exists) {
            $transfer->merchant()->associate($merchant)->save();
        }

        $locked = MerchantTransfer::query()->lockForUpdate()->findOrFail($transfer->id);

        if (! $locked->status->isOpen()) {
            return $locked;
        }

        $this->eligible(Installment::query()->ofBank($bank), $month)
            ->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($merchant))
            ->update(['merchant_transfer_id' => $locked->id]);

        $locked->forceFill(['amount' => (int) $locked->installments()->sum('amount'), 'installment_count' => $locked->installments()->count()])->save();

        return $locked;
    }

    /**
     * @param  Builder<Installment>  $installments
     * @return Builder<Installment>
     */
    private function eligible(Builder $installments, CarbonImmutable $month): Builder
    {
        return $installments->whereState('status', Deducted::class)->whereNull('merchant_transfer_id')->whereDate('due_month', '<=', $month->toDateString());
    }
}
