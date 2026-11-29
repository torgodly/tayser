<?php

declare(strict_types=1);

namespace App\Support\Transfers;

use App\Contracts\Transfers\MerchantTransfersPaused;
use App\Enums\Deductions\CollectionAlert;
use App\Models\MerchantTransfer;
use App\States\Transfers\MerchantTransferStatus\Paused;
use App\States\Transfers\MerchantTransferStatus\Scheduled;
use App\Support\Deductions\CollectionNotifier;

/**
 * Keeps an open transfer's pause in step with the store's account (GS8-02, B6-03): paused with its
 * reason while `MerchantTransfersPaused` says so (the store is told once), back to ready when it no
 * longer does. Money never goes to an account both sides have not confirmed.
 */
final readonly class TransferPause
{
    public function __construct(private MerchantTransfersPaused $paused) {}

    public function refresh(MerchantTransfer $transfer): MerchantTransfer
    {
        $reason = $this->paused->reasonFor($transfer->merchant);

        if ($reason !== null && $transfer->status->canTransitionTo(Paused::class)) {
            $transfer->forceFill(['paused_reason' => $reason]);
            $transfer->status->transitionTo(Paused::class);
            CollectionNotifier::merchant($transfer->merchant, CollectionAlert::TransferPaused, [
                'transfer' => $transfer->public_id, 'reference' => $transfer->reference(), 'reason' => $reason->value,
            ]);
        } elseif ($reason !== null && $transfer->status instanceof Paused && $transfer->paused_reason !== $reason) {
            $transfer->forceFill(['paused_reason' => $reason])->save();
        } elseif ($reason === null && $transfer->status instanceof Paused) {
            $transfer->forceFill(['paused_reason' => null]);
            $transfer->status->transitionTo(Scheduled::class);
        }

        return $transfer;
    }
}
