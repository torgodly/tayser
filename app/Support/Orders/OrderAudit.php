<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\Order;
use App\Models\User;

/**
 * Audits a staff decision on an order in the merchant's log (ADR 0003 §3): the status before and
 * after, and the reason.
 *
 * @param  array<string, mixed>  $after
 */
final class OrderAudit
{
    /**
     * @param  array<string, mixed>  $after
     */
    public static function record(AuditEvent $event, User $actor, Order $order, string $before, array $after = [], ?string $reason = null): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: $event,
            actor: $actor,
            organization: $order->merchant,
            subject: $order,
            reason: $reason,
            before: ['status' => $before],
            after: ['status' => $order->status->getValue(), ...$after],
        ));
    }
}
