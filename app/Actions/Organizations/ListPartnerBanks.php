<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Enums\Organizations\BankStatus;
use App\Models\Bank;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The partner banks a store can be paid at (MW-0.4 step 6 «المصرف», MW-0.5 «المصارف»): active banks
 * only, by name, as public ids and names.
 */
class ListPartnerBanks
{
    use AsAction;

    /**
     * @return list<array{public_id: string, name: string}>
     */
    public function handle(): array
    {
        return array_values(Bank::query()->where('status', BankStatus::Active)->orderBy('name')->get()
            ->map(fn (Bank $bank): array => ['public_id' => $bank->public_id, 'name' => $bank->displayName()])
            ->all());
    }
}
