<?php

declare(strict_types=1);

namespace App\Enums\Governance;

use App\Data\Governance\CashSwitchChange;
use App\Data\Governance\DunningDurationsChange;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use App\Support\Governance\Handlers\CashSwitchChangeHandler;
use App\Support\Governance\Handlers\DunningDurationsChangeHandler;

/**
 * Changes that need a second person's approval (ADR 0003 §1). Phase 0 ships the two
 * platform-policy types as the reference; later phases add the rest of the ADR's list.
 */
enum ApprovalType: string
{
    case CashSwitchChange = 'cash_switch_change';
    case DunningDurationsChange = 'dunning_durations_change';

    public function handler(): ApprovalHandler
    {
        return app(match ($this) {
            self::CashSwitchChange => CashSwitchChangeHandler::class,
            self::DunningDurationsChange => DunningDurationsChangeHandler::class,
        });
    }

    /**
     * Rebuilds the typed payload from what was stored on the request.
     *
     * @param  array<string, mixed>  $stored
     */
    public function payloadFrom(array $stored): ApprovalPayload
    {
        return match ($this) {
            self::CashSwitchChange => CashSwitchChange::fromArray($stored),
            self::DunningDurationsChange => DunningDurationsChange::fromArray($stored),
        };
    }

    /**
     * How long a request may wait for its checker before it expires.
     */
    public function lifetimeHours(): int
    {
        return 7 * 24;
    }
}
