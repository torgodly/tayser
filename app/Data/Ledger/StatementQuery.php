<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Models\LedgerAccount;
use Illuminate\Database\Eloquent\Model;

/**
 * Which account statement page to read: one account over a period, optionally for one
 * counterparty (a customer, a merchant), paginated.
 */
final readonly class StatementQuery
{
    public const int MAX_PER_PAGE = 200;

    public function __construct(
        public LedgerAccount $account,
        public LedgerPeriod $period = new LedgerPeriod,
        public ?Model $counterparty = null,
        public int $page = 1,
        public int $perPage = 50,
    ) {}

    public function figure(): LedgerFigure
    {
        return new LedgerFigure($this->account->book, [$this->account->code], $this->period, $this->counterparty);
    }

    public function openingFigure(): LedgerFigure
    {
        $before = new LedgerPeriod(null, $this->period->from);

        return new LedgerFigure($this->account->book, [$this->account->code], $before, $this->counterparty);
    }

    public function boundedPerPage(): int
    {
        return max(1, min($this->perPage, self::MAX_PER_PAGE));
    }
}
