<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Data\Deductions\CollectionPage;
use App\Models\Bank;
use App\Models\MerchantTransfer;
use App\Models\User;
use App\States\Transfers\MerchantTransferStatus\Failed;
use App\States\Transfers\MerchantTransferStatus\Late;
use App\States\Transfers\MerchantTransferStatus\Paused;
use App\States\Transfers\MerchantTransferStatus\Received;
use App\States\Transfers\MerchantTransferStatus\Scheduled;
use App\States\Transfers\MerchantTransferStatus\Sent;
use App\Support\Deductions\CollectionPresenter;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank's monthly transfers to merchants (B-6.1) for a deduction month: the KPI tabs (this
 * month, ready to execute, paused with their reason, executed) and a page of transfers, those
 * needing the officer first. Tayser's finance team may watch it.
 */
class ListBankTransfers
{
    use AsAction;

    public function handle(User $actor, Bank $bank, CarbonImmutable $month, int $perPage = 25): CollectionPage
    {
        Gate::forUser($actor)->authorize('viewBank', [MerchantTransfer::class, $bank]);
        $month = DeductionCalendar::month($month);

        $ofMonth = $bank->merchantTransfers()->whereDate('month', $month->toDateString());
        $figure = fn (array $states): array => [
            'count' => (clone $ofMonth)->whereIn('status', $states)->count(),
            'amount' => (int) (clone $ofMonth)->whereIn('status', $states)->sum('amount'),
        ];

        $items = (clone $ofMonth)->with(['merchant', 'bank'])
            ->orderByRaw('case when status in (?, ?, ?) then 0 when status = ? then 1 else 2 end', [Scheduled::$name, Late::$name, Failed::$name, Paused::$name])
            ->orderBy('id')
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (MerchantTransfer $transfer): array => CollectionPresenter::transfer($transfer, true));

        return new CollectionPage([
            'month' => $month->format('Y-m'),
            'transfer_date' => DeductionCalendar::transferDate($bank, $month)->toDateString(),
            'this_month' => ['count' => (clone $ofMonth)->count(), 'amount' => (int) (clone $ofMonth)->sum('amount')],
            'ready' => $figure([Scheduled::$name, Late::$name, Failed::$name]),
            'paused' => $figure([Paused::$name]),
            'awaiting_reference' => $figure([Sent::$name]),
            'executed' => $figure([Received::$name]),
        ], $items);
    }
}
