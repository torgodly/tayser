<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Enums\Deductions\CollectionRefusalReason;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\MerchantTransfer;
use App\Models\User;
use App\States\Transfers\MerchantTransferStatus\Sent;
use App\Support\Transfers\MerchantTransferSettlement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A manual bank's officer confirms a transfer they paid with the bank's reference (B-6.1 «تم
 * التحويل», GS8-01): the installments become transferred, the books and Tayser's share are posted,
 * and the store sees it in its finance at once.
 */
class ConfirmMerchantTransfer
{
    use AsAction;

    public function handle(User $actor, MerchantTransfer $transfer, string $bankReference): MerchantTransfer
    {
        Gate::forUser($actor)->authorize('execute', $transfer);
        $reference = trim($bankReference);

        if ($reference === '' || mb_strlen($reference) > 64) {
            throw new CollectionRefused(CollectionRefusalReason::ReferenceRequired);
        }

        return DB::transaction(function () use ($actor, $transfer, $reference): MerchantTransfer {
            $locked = MerchantTransfer::query()->with(['merchant', 'bank'])->lockForUpdate()->findOrFail($transfer->id);

            if (! $locked->status instanceof Sent) {
                throw new CollectionRefused(CollectionRefusalReason::WrongStep);
            }

            return MerchantTransferSettlement::receive($locked, $reference, $actor);
        });
    }
}
