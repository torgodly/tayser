<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\AccountingAssistantReport;
use App\Data\Billing\AssistantAlert;
use App\Enums\Billing\MonthCloseTaskType as Task;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\TayserOrganization;
use App\Models\User;
use App\States\Billing\PendingVerification;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\InvoiceDrafting;
use App\Support\Billing\ShareBookFigures;
use App\Support\Billing\ShareReconciliation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The rule-based accounting assistant for one store and month (rules.md R8.5, MW-7.5): the
 * reconciliation alerts (books against invoices, accruals and the bank's transfers), the late
 * alerts and the month-close checklist. The store's owner sees its own book; Tayser finance sees
 * Tayser's book plus the payments waiting for it. Explaining a figure is ExplainShareFigure.
 */
class BuildAccountingAssistant
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, CarbonImmutable $month, ?CarbonImmutable $now = null): AccountingAssistantReport
    {
        Gate::forUser($actor)->authorize('viewAny', [TayserInvoice::class, $merchant]);

        $period = BillingCalendar::monthOf($month);
        $rules = new ShareReconciliation(new ShareBookFigures($merchant, TayserOrganization::current(), $actor->belongsToOrganization($merchant)));
        $reconciliation = $rules->reconcile($period);
        $alerts = [...$reconciliation, ...$rules->lateItems(BillingCalendar::today($now))];

        return new AccountingAssistantReport($period, $alerts, $this->checklist($merchant, $period, $reconciliation, BillingCalendar::today($now)));
    }

    /**
     * @param  list<AssistantAlert>  $reconciliation
     * @return array<string, bool>
     */
    private function checklist(Merchant $merchant, CarbonImmutable $period, array $reconciliation, CarbonImmutable $today): array
    {
        $invoice = $merchant->tayserInvoices()->billed()->whereDate('period_start', $period->toDateString())->first();
        $ended = $period->lessThan(BillingCalendar::monthOf($today));
        $nothingToBill = $ended && $invoice === null && InvoiceDrafting::draft($merchant, $period)->isEmpty();

        return [
            Task::InvoiceIssued->value => $invoice !== null || $nothingToBill,
            Task::PaymentsVerified->value => ! $merchant->merchantPayments()->whereState('status', PendingVerification::class)->exists(),
            Task::PaymentsMatched->value => ! $merchant->merchantPayments()->unapplied()->exists(),
            Task::InvoiceSettled->value => $invoice?->isPaid() ?? $nothingToBill,
            Task::BooksReconciled->value => $reconciliation === [],
        ];
    }
}
