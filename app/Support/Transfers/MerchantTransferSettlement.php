<?php

declare(strict_types=1);

namespace App\Support\Transfers;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Governance\AuditEvent;
use App\Models\Installment;
use App\Models\MerchantTransfer;
use App\Models\User;
use App\States\Plans\InstallmentStatus\Transferred;
use App\States\Transfers\MerchantTransferStatus\Received;
use App\Support\Deductions\CollectionLedger;
use App\Support\Deductions\CollectionNotifier;
use Carbon\CarbonImmutable;

/**
 * A sent transfer confirmed with the bank's reference (GS8-01 «التحويل بتأكيد»): its installments
 * become transferred, the transfer is posted in the merchant's and the bank's books, Tayser's share
 * accrues on each transferred installment at the order's rate (R5.1, «only transferred installments
 * accrue the share», §8.5), and the store sees it in its finance at once. Inside the caller's
 * transaction, on a locked transfer.
 */
final class MerchantTransferSettlement
{
    public static function receive(MerchantTransfer $transfer, string $reference, ?User $actor): MerchantTransfer
    {
        $now = CarbonImmutable::now();
        $transfer->forceFill(['bank_reference' => $reference, 'received_at' => $now])->confirmedBy()->associate($actor);
        $transfer->status->transitionTo(Received::class);

        $transfer->installments()->lazyById(200)->each(function (Installment $installment) use ($now): void {
            $installment->forceFill(['transferred_at' => $now]);
            $installment->status->transitionTo(Transferred::class);
        });

        CollectionLedger::transferred($transfer, $now);

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::MerchantTransferConfirmed,
            actor: $actor,
            organization: $transfer->bank,
            subject: $transfer,
            after: ['reference' => $transfer->reference(), 'bank_reference' => $reference, 'amount' => $transfer->amount, 'installment_count' => $transfer->installment_count],
        ));
        CollectionNotifier::merchant($transfer->merchant, CollectionAlert::TransferReceived, [
            'transfer' => $transfer->public_id, 'reference' => $transfer->reference(), 'amount' => $transfer->amount, 'bank_reference' => $reference,
        ]);

        return $transfer;
    }
}
