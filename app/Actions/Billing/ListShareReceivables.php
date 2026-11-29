<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\ReceivableRow;
use App\Enums\Ledger\AgingBucket;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use App\Support\Billing\BillingCalendar;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's share receivables per store (A-7.0 table, R8.4): every store with an open invoice, the
 * most overdue first, with its due, paid, remaining and the overdue remainder aged by days past each
 * invoice's due date (Tripoli days). Two queries per page.
 */
class ListShareReceivables
{
    use AsAction;

    public const int MAX_PER_PAGE = 50;

    /**
     * @return LengthAwarePaginator<int, ReceivableRow>
     */
    public function handle(User $actor, int $page = 1, int $perPage = 20, ?CarbonImmutable $now = null): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('manageReceivables', TayserInvoice::class);
        $today = BillingCalendar::today($now);

        $merchants = Merchant::query()
            ->whereHas('tayserInvoices', fn ($invoices) => $invoices->open())
            ->withMin(['tayserInvoices as oldest_due_on' => fn ($invoices) => $invoices->open()], 'due_on')
            ->with(['tayserInvoices' => fn ($invoices) => $invoices->open()->orderBy('period_start')])
            ->orderBy('oldest_due_on')->orderBy('id')
            ->paginate(max(1, min($perPage, self::MAX_PER_PAGE)), ['*'], 'page', max(1, $page));

        return $merchants->through(fn (Merchant $merchant): ReceivableRow => $this->row($merchant, $today));
    }

    private function row(Merchant $merchant, CarbonImmutable $today): ReceivableRow
    {
        $aging = [];
        $notYetDue = Lyd::zero();

        foreach ($merchant->tayserInvoices as $invoice) {
            $late = (int) CarbonImmutable::parse($invoice->due_on->toDateString(), $today->getTimezone())->diffInDays($today, false);

            if ($late <= 0) {
                $notYetDue = $notYetDue->plus($invoice->remaining());

                continue;
            }

            $bucket = AgingBucket::forAge($late)->value;
            $aging[$bucket] = ($aging[$bucket] ?? Lyd::zero())->plus($invoice->remaining());
        }

        $oldest = $merchant->tayserInvoices->first();

        return new ReceivableRow(
            merchant: $merchant,
            due: Lyd::ofDirham((int) $merchant->tayserInvoices->sum('total_amount')),
            paid: Lyd::ofDirham((int) $merchant->tayserInvoices->sum('paid_amount')),
            notYetDue: $notYetDue,
            aging: $aging,
            oldest: $oldest,
            daysOverdue: $oldest === null ? 0 : max(0, (int) CarbonImmutable::parse($oldest->due_on->toDateString(), $today->getTimezone())->diffInDays($today, false)),
        );
    }
}
