<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingAlert;
use App\Models\TayserInvoice;
use App\States\Billing\Issued;
use App\States\Billing\Overdue;
use App\Support\Billing\BillingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The daily dunning run (rules.md R5.6, GS8-04), in Tripoli days with the PlatformSettings
 * durations: an issued invoice past its due date (`dunning_reminder_days` after its month) becomes
 * overdue and the owner is reminded; an overdue invoice still unpaid `dunning_suspend_days` after its
 * month is flagged once and Tayser finance is told to propose suspending installment selling (the
 * suspension itself needs the general manager's approval). Idempotent.
 */
class RunShareDunning
{
    use AsAction;

    public string $commandSignature = 'billing:run-dunning';

    public string $commandDescription = 'Mark overdue share invoices, remind owners and suggest suspensions.';

    public function __construct(private readonly BillingCalendar $calendar) {}

    /**
     * @return array{overdue: int, suggested: int}
     */
    public function handle(?CarbonImmutable $now = null): array
    {
        $today = BillingCalendar::today($now);
        $overdue = 0;
        $suggested = 0;

        TayserInvoice::query()->whereState('status', Issued::class)->where('due_on', '<', $today->toDateString())
            ->orderBy('id')->chunkById(100, function ($invoices) use (&$overdue): void {
                $invoices->each(function (TayserInvoice $invoice) use (&$overdue): void {
                    $overdue += $this->markOverdue($invoice) ? 1 : 0;
                });
            });

        TayserInvoice::query()->whereState('status', Overdue::class)->whereNull('suspension_suggested_at')
            ->with('merchant')->orderBy('id')->chunkById(100, function ($invoices) use ($today, &$suggested): void {
                $invoices->each(function (TayserInvoice $invoice) use ($today, &$suggested): void {
                    $suggested += $this->suggestSuspension($invoice, $today) ? 1 : 0;
                });
            });

        return ['overdue' => $overdue, 'suggested' => $suggested];
    }

    public function asCommand(Command $command): void
    {
        $result = $this->handle();
        $command->info("{$result['overdue']} invoice(s) overdue; {$result['suggested']} suspension(s) suggested.");
    }

    private function markOverdue(TayserInvoice $invoice): bool
    {
        return DB::transaction(function () use ($invoice): bool {
            $locked = TayserInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if (! $locked->status instanceof Issued) {
                return false;
            }

            $locked->status->transitionTo(Overdue::class);
            SendInvoiceReminder::run(null, $locked);

            return true;
        });
    }

    private function suggestSuspension(TayserInvoice $invoice, CarbonImmutable $today): bool
    {
        if ($today->lessThan($this->calendar->suspensionFrom($invoice->period())) || ! $invoice->merchant->sellsOnInstallments()) {
            return false;
        }

        $invoice->forceFill(['suspension_suggested_at' => now()])->save();
        NotifyFinanceTeam::run(BillingAlert::SuspensionSuggested, [
            'invoice' => $invoice->public_id, 'reference' => $invoice->reference, 'merchant' => $invoice->merchant->trade_name, 'amount' => $invoice->total_amount - $invoice->paid_amount,
        ]);

        return true;
    }
}
