<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Enums\Ledger\LedgerAccountCode;
use App\Enums\Ledger\LedgerEventType;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * Where a figure on a statement comes from: the journal lines of a book's accounts in a period,
 * optionally for one counterparty and some event types. TraceLedgerFigure resolves it to those
 * lines, so every number can be explained by its source (rules.md R8.5).
 */
final readonly class LedgerFigure
{
    /**
     * @param  list<LedgerAccountCode>  $accounts
     * @param  list<LedgerEventType>  $events  empty for every event type
     */
    public function __construct(
        public Merchant|Bank|TayserOrganization $book,
        public array $accounts,
        public LedgerPeriod $period,
        public ?Model $counterparty = null,
        public array $events = [],
    ) {}
}
