<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\TayserInvoice;
use App\Support\Billing\BillingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The daily auto-debit run (MW-7.2): every open invoice whose debit date (5 days after the owner got
 * it) has come is debited once through its store's mandate. Idempotent: an attempted invoice is
 * never debited again.
 */
class CollectAutoDebits
{
    use AsAction;

    public string $commandSignature = 'billing:collect-auto-debits';

    public string $commandDescription = 'Debit due Tayser share invoices of stores with an active auto-debit.';

    public function handle(?CarbonImmutable $now = null): int
    {
        $collected = 0;

        TayserInvoice::query()->open()->whereNull('auto_debit_attempted_at')
            ->whereNotNull('auto_debit_on')->where('auto_debit_on', '<', BillingCalendar::today($now)->addDay()->toDateString())
            ->orderBy('id')->chunkById(100, function ($invoices) use ($now, &$collected): void {
                foreach ($invoices as $invoice) {
                    $collected += CollectInvoiceAutoDebit::run($invoice, $now) === null ? 0 : 1;
                }
            });

        return $collected;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Collected {$this->handle()} auto-debit(s).");
    }
}
