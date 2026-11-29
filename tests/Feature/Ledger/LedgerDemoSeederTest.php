<?php

declare(strict_types=1);

use App\Models\Bank;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use Database\Seeders\LedgerDemoSeeder;

it('opens every organization\'s book once, however often it runs', function (): void {
    TayserOrganization::factory()->create();
    Bank::factory()->create();
    Merchant::factory()->count(2)->create();

    $this->seed(LedgerDemoSeeder::class);
    $this->seed(LedgerDemoSeeder::class);

    expect(LedgerAccount::query()->count())->toBe(6 + 7 + 2 * 15); // the merchant chart has 15 accounts (1115 receivable from drivers), the bank's 7 (1201 branch cash, wave 3 N2)
});
