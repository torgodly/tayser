<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Audits a fulfilment step in the merchant's log (ADR 0003 §3): handovers, code locks, failed
 * deliveries, driver changes, cash handovers and settlements, with public ids and amounts only.
 */
final class FulfilmentAudit
{
    /**
     * @param  array<string, mixed>  $after
     */
    public static function order(AuditEvent $event, User $actor, Order $order, array $after = [], ?string $reason = null): void
    {
        self::record($event, $actor, $order->merchant, $order, [], $after, $reason);
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function driver(AuditEvent $event, User $actor, Driver $driver, array $before = [], array $after = []): void
    {
        self::record($event, $actor, $driver->merchant, $driver, $before, $after);
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function record(AuditEvent $event, User $actor, Merchant $merchant, Model $subject, array $before = [], array $after = [], ?string $reason = null): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: $event,
            actor: $actor,
            organization: $merchant,
            subject: $subject,
            reason: $reason,
            before: $before,
            after: $after,
        ));
    }
}
