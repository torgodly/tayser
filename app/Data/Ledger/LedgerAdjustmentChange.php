<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Enums\Governance\ApprovalType;
use App\Enums\Ledger\LedgerAccountCode;
use App\Support\Governance\ApprovalPayload;
use App\Support\Money\Lyd;

/**
 * A proposed manual adjustment (قيد تسوية, B-8.1): either balanced lines to post, or the public id
 * of an entry to reverse. Amounts are integer dirham; account codes come from the book's chart.
 */
final readonly class LedgerAdjustmentChange implements ApprovalPayload
{
    /**
     * @param  list<array{account: string, debit: int, credit: int, description: string|null}>  $lines
     */
    public function __construct(
        public string $memo,
        public array $lines = [],
        public ?string $reversesEntry = null,
    ) {}

    public function type(): ApprovalType
    {
        return ApprovalType::LedgerAdjustment;
    }

    /**
     * The lines as journal line data; null when one names an unknown account.
     *
     * @return list<JournalLineData>|null
     */
    public function journalLines(): ?array
    {
        $lines = [];

        foreach ($this->lines as $line) {
            $account = LedgerAccountCode::tryFrom($line['account']);

            if ($account === null) {
                return null;
            }

            $lines[] = new JournalLineData($account, Lyd::ofDirham($line['debit']), Lyd::ofDirham($line['credit']), description: $line['description']);
        }

        return $lines;
    }

    /**
     * @return array{memo: string, lines: list<array{account: string, debit: int, credit: int, description: string|null}>, reverses_entry: string|null}
     */
    public function toArray(): array
    {
        return ['memo' => $this->memo, 'lines' => $this->lines, 'reverses_entry' => $this->reversesEntry];
    }

    public static function fromArray(array $stored): static
    {
        $lines = [];

        foreach (is_array($stored['lines'] ?? null) ? $stored['lines'] : [] as $line) {
            $lines[] = [
                'account' => (string) ($line['account'] ?? ''),
                'debit' => (int) ($line['debit'] ?? 0),
                'credit' => (int) ($line['credit'] ?? 0),
                'description' => isset($line['description']) ? (string) $line['description'] : null,
            ];
        }

        $reverses = $stored['reverses_entry'] ?? null;

        return new self((string) ($stored['memo'] ?? ''), $lines, is_string($reverses) ? $reverses : null);
    }
}
