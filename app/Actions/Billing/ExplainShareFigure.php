<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Ledger\TraceLedgerFigure;
use App\Actions\TayserShare\BuildMerchantShareStatement;
use App\Data\Ledger\LedgerPeriod;
use App\Data\Ledger\TracedFigure;
use App\Enums\Billing\AssistantFigure;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\ShareBookFigures;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «Explain this figure» (rules.md R8.5, MW-7.5): answers a prepared question about the store's share
 * with the journal lines behind it, each with its entry and business source, in the viewer's own
 * book (TraceLedgerFigure). Due and paid are the share statement's figures; invoiced is the month's
 * invoice (posted when issued, the next month); outstanding is everything still owed.
 */
class ExplainShareFigure
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, AssistantFigure $figure, CarbonImmutable $month, int $page = 1): TracedFigure
    {
        Gate::forUser($actor)->authorize('viewAny', [TayserInvoice::class, $merchant]);

        $period = BillingCalendar::monthOf($month);
        $books = new ShareBookFigures($merchant, TayserOrganization::current(), $actor->belongsToOrganization($merchant));

        $ledgerFigure = match ($figure) {
            AssistantFigure::Due => BuildMerchantShareStatement::run($actor, $merchant, $period)->dueFigure,
            AssistantFigure::Paid => BuildMerchantShareStatement::run($actor, $merchant, $period)->paidFigure,
            AssistantFigure::Invoiced => $books->invoiced(LedgerPeriod::month(BillingCalendar::issuedOn($period))),
            AssistantFigure::Outstanding => $books->owed(),
        };

        return TraceLedgerFigure::run($actor, $ledgerFigure, $page);
    }
}
