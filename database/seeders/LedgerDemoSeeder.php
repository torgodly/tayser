<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Ledger\OpenLedgerBook;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use Illuminate\Database\Seeder;

/**
 * Opens every demo organization's book with its chart of accounts (Arabic and English names).
 * Journal entries come from the business events themselves (sales, deductions, transfers,
 * accruals), so the domains that own those records seed them.
 */
class LedgerDemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([TayserOrganization::query()->get(), Bank::query()->get(), Merchant::query()->get()] as $organizations) {
            foreach ($organizations as $organization) {
                OpenLedgerBook::run($organization);
            }
        }
    }
}
