<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\User;
use App\States\Customers\Active;
use App\States\Customers\Frozen;
use App\States\Customers\Suspended;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Recalculates the monthly limit of a bank's customers after its limit policy changed (GS12-01),
 * as a queued job, one chunk at a time in id order: each customer in its own short transaction
 * under a row lock, texted after that commit, then the next chunk is queued. Idempotent: a
 * customer already on the current policy changes nothing and gets no message. Returns how many
 * limits this chunk changed.
 */
class RecalculateBankCustomerLimits
{
    use AsAction;

    public const int CHUNK_SIZE = 200;

    public function handle(Bank $bank, string $reason, ?User $actor = null, int $afterId = 0, int $chunkSize = self::CHUNK_SIZE): int
    {
        $ids = $bank->customers()
            ->whereIn('status', [Active::$name, Suspended::$name, Frozen::$name])
            ->whereNotNull('bank_salary_amount')
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($chunkSize)
            ->pluck('id');

        $changed = 0;

        foreach ($ids as $id) {
            $changed += DB::transaction(function () use ($bank, $id, $actor, $reason): int {
                $customer = Customer::query()->whereKey($id)->lockForUpdate()->firstOrFail();
                $customer->setRelation('bank', $bank);

                return RecalculateCustomerAvailable::run($customer, $actor, $reason)->changed() ? 1 : 0;
            });
        }

        if ($ids->count() === $chunkSize) {
            self::dispatch($bank, $reason, $actor, (int) $ids->last(), $chunkSize);
        }

        return $changed;
    }
}
