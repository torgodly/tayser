<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\States\Billing\Upcoming;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\InvoiceDrafting;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The monthly invoicing run (rules.md R5.4, domain.md §6): on the 1st of a month, in Tripoli time,
 * every merchant with something left to bill gets last month's invoice; an upcoming invoice left
 * from an earlier month (a missed run) is issued first. Then the running month's upcoming invoices
 * are refreshed. Scheduled daily, so a missed day catches up; idempotent.
 */
class IssueTayserInvoices
{
    use AsAction;

    public string $commandSignature = 'billing:issue-invoices';

    public string $commandDescription = 'Issue last month\'s Tayser share invoices and refresh the upcoming ones.';

    /**
     * @return array{issued: int, upcoming: int}
     */
    public function handle(?CarbonImmutable $now = null): array
    {
        $current = BillingCalendar::monthOf(BillingCalendar::today($now));
        $issued = $this->issueStaleUpcoming($current, $now);

        InvoiceDrafting::merchantsToBill($current->subMonth())->orderBy('id')->chunkById(100, function ($merchants) use ($current, $now, &$issued): void {
            foreach ($merchants as $merchant) {
                $issued += IssueTayserInvoice::run($merchant, $current->subMonth(), $now) === null ? 0 : 1;
            }
        });

        $upcoming = 0;
        InvoiceDrafting::merchantsToBill($current)->orderBy('id')->chunkById(100, function ($merchants) use ($now, &$upcoming): void {
            foreach ($merchants as $merchant) {
                $upcoming += PrepareUpcomingInvoice::run($merchant, $now) === null ? 0 : 1;
            }
        });

        return ['issued' => $issued, 'upcoming' => $upcoming];
    }

    public function asCommand(Command $command): void
    {
        $result = $this->handle();
        $command->info("Issued {$result['issued']} invoice(s); {$result['upcoming']} upcoming.");
    }

    private function issueStaleUpcoming(CarbonImmutable $current, ?CarbonImmutable $now): int
    {
        $issued = 0;

        TayserInvoice::query()->whereState('status', Upcoming::class)
            ->where('period_start', '<', $current->subMonth()->toDateString())
            ->with('merchant')->orderBy('period_start')->orderBy('id')
            ->each(function (TayserInvoice $invoice) use ($now, &$issued): void {
                $issued += IssueTayserInvoice::run($invoice->merchant, $invoice->period(), $now) === null ? 0 : 1;
            });

        return $issued;
    }
}
