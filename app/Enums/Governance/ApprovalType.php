<?php

declare(strict_types=1);

namespace App\Enums\Governance;

use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use App\Support\Governance\Handlers\ActivationReopenHandler;
use App\Support\Governance\Handlers\BankLimitPolicyChangeHandler;
use App\Support\Governance\Handlers\CashSwitchChangeHandler;
use App\Support\Governance\Handlers\DunningDurationsChangeHandler;
use App\Support\Governance\Handlers\InstallmentSellingSuspensionHandler;
use App\Support\Governance\Handlers\LedgerAdjustmentHandler;
use App\Support\Governance\Handlers\LimitIncreaseRecommendationHandler;
use App\Support\Governance\Handlers\MerchantRateChangeHandler;
use App\Support\Governance\Handlers\MerchantSuspensionHandler;
use App\Support\Governance\Handlers\RiskFlagLiftHandler;

/**
 * Changes that need a second person's approval (ADR 0003 §1). Phase 0 ships the two
 * platform-policy types as the reference; later phases add the rest of the ADR's list.
 */
enum ApprovalType: string
{
    case CashSwitchChange = 'cash_switch_change';
    case DunningDurationsChange = 'dunning_durations_change';
    case LedgerAdjustment = 'ledger_adjustment';
    case BankLimitPolicyChange = 'bank_limit_policy_change';
    case ActivationReopen = 'activation_reopen';
    case LimitIncreaseRecommendation = 'limit_increase_recommendation';
    case MerchantRateChange = 'merchant_rate_change';
    case MerchantSuspension = 'merchant_suspension';
    case InstallmentSellingSuspension = 'installment_selling_suspension';
    case RiskFlagLift = 'risk_flag_lift';

    public function handler(): ApprovalHandler
    {
        return app(match ($this) {
            self::CashSwitchChange => CashSwitchChangeHandler::class,
            self::DunningDurationsChange => DunningDurationsChangeHandler::class,
            self::LedgerAdjustment => LedgerAdjustmentHandler::class,
            self::BankLimitPolicyChange => BankLimitPolicyChangeHandler::class,
            self::ActivationReopen => ActivationReopenHandler::class,
            self::LimitIncreaseRecommendation => LimitIncreaseRecommendationHandler::class,
            self::MerchantRateChange => MerchantRateChangeHandler::class,
            self::MerchantSuspension => MerchantSuspensionHandler::class,
            self::InstallmentSellingSuspension => InstallmentSellingSuspensionHandler::class,
            self::RiskFlagLift => RiskFlagLiftHandler::class,
        });
    }

    /**
     * Rebuilds the typed payload from what was stored on the request.
     *
     * @param  array<string, mixed>  $stored
     */
    public function payloadFrom(array $stored): ApprovalPayload
    {
        return $this->handler()->payloadFrom($stored);
    }

    /**
     * How long a request may wait for its checker before it expires.
     */
    public function lifetimeHours(): int
    {
        return 7 * 24;
    }
}
