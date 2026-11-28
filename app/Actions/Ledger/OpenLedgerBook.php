<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Enums\Ledger\LedgerAccountCode;
use App\Models\Bank;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Makes sure an organization's book holds every account of its type's chart and returns them in
 * code order. Idempotent and safe under concurrency: missing accounts are created, existing ones kept.
 */
class OpenLedgerBook
{
    use AsAction;

    /**
     * @return list<LedgerAccount> in code order
     */
    public function handle(Merchant|Bank|TayserOrganization $book): array
    {
        $accounts = $book->ledgerAccounts()->get()->keyBy(fn (LedgerAccount $account): string => $account->code->value)->all();

        foreach (LedgerAccountCode::chartFor($book->organizationType()) as $code) {
            $accounts[$code->value] ??= $this->open($book, $code);
        }

        ksort($accounts);

        return array_values($accounts);
    }

    private function open(Merchant|Bank|TayserOrganization $book, LedgerAccountCode $code): LedgerAccount
    {
        try {
            // Its own (nested) transaction, so a lost race only rolls back to a savepoint on PostgreSQL.
            return DB::transaction(fn (): LedgerAccount => $book->ledgerAccounts()->create([
                'code' => $code,
                'name_ar' => $code->label('ar'),
                'name_en' => $code->label('en'),
                'type' => $code->type(),
            ]));
        } catch (UniqueConstraintViolationException) {
            return $book->ledgerAccounts()->where('code', $code)->sole();
        }
    }
}
