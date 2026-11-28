<?php

declare(strict_types=1);

namespace App\Data\Governance;

use App\Enums\Governance\ApprovalType;
use App\Support\Governance\ApprovalPayload;
use InvalidArgumentException;

/**
 * A proposal for the dunning clock: the reminder after N days unpaid, then installment
 * selling suspended after M days (M > N).
 */
final readonly class DunningDurationsChange implements ApprovalPayload
{
    public const int MAX_DAYS = 180;

    public function __construct(public int $reminderDays, public int $suspendDays)
    {
        if ($reminderDays < 1 || $suspendDays <= $reminderDays || $suspendDays > self::MAX_DAYS) {
            throw new InvalidArgumentException('The suspension must come after the reminder, within 180 days.');
        }
    }

    public function type(): ApprovalType
    {
        return ApprovalType::DunningDurationsChange;
    }

    /**
     * @return array{reminder_days: int, suspend_days: int}
     */
    public function toArray(): array
    {
        return ['reminder_days' => $this->reminderDays, 'suspend_days' => $this->suspendDays];
    }

    public static function fromArray(array $stored): static
    {
        return new self((int) $stored['reminder_days'], (int) $stored['suspend_days']);
    }
}
