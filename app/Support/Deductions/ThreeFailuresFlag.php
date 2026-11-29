<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Actions\Customers\NotifyCustomer;
use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Deductions\CollectionMessage;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Risk\RiskFlagStatus;
use App\Enums\Risk\RiskFlagType;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\RiskFlag;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use Illuminate\Database\Eloquent\Builder;

/**
 * Three failed installments flag the customer and stop new installment purchases (R4.6, GS7-04).
 * Failures are cumulative across the customer's plans: each month that still failed after the
 * retry counts once. After a lift, counting starts again from the lift. Runs inside the caller's
 * transaction; the customer row is locked while the flag is raised.
 */
final class ThreeFailuresFlag
{
    public const int THRESHOLD = 3;

    public static function check(Customer $customer): ?RiskFlag
    {
        $locked = Customer::query()->with('bank')->lockForUpdate()->findOrFail($customer->id);

        if ($locked->riskFlags()->raised()->where('type', RiskFlagType::ThreeFailures)->exists()) {
            return null;
        }

        $failures = self::failuresSinceLastLift($locked);

        return $failures >= self::THRESHOLD ? self::raise($locked, $failures) : null;
    }

    public static function failuresSinceLastLift(Customer $customer): int
    {
        $liftedAt = $customer->riskFlags()->where('type', RiskFlagType::ThreeFailures)->where('status', RiskFlagStatus::Lifted)->max('lifted_at');

        return Installment::query()
            ->whereState('status', MovedToEnd::class)
            ->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($customer))
            ->when($liftedAt !== null, fn (Builder $query) => $query->where('failed_at', '>', $liftedAt))
            ->count();
    }

    private static function raise(Customer $customer, int $failures): RiskFlag
    {
        $flag = $customer->riskFlags()->create(['type' => RiskFlagType::ThreeFailures, 'failure_count' => $failures, 'raised_at' => now()]);
        $customer->forceFill([
            'failure_flagged_at' => now(),
            'purchase_blocked_reason' => $customer->purchase_blocked_reason ?? RiskFlagType::ThreeFailures->value,
        ])->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::CustomerFlagged,
            actor: null,
            organization: $customer->bank,
            subject: $flag,
            after: ['type' => RiskFlagType::ThreeFailures->value, 'failure_count' => $failures],
        ));
        NotifyCustomer::run($customer, CollectionMessage::PurchasesPaused);
        $details = ['customer' => $customer->public_id, 'flag' => $flag->public_id, 'failure_count' => $failures];
        CollectionNotifier::tayser(CollectionAlert::CustomerFlagged, $details, AdminPermission::RiskManage, AdminPermission::CustomersFlagLiftPropose);

        return $flag;
    }
}
