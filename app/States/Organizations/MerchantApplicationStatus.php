<?php

declare(strict_types=1);

namespace App\States\Organizations;

use App\Models\MerchantApplication;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * A store application (MW-0.4, MW-0.6, A-3.1): a draft the applicant fills step by step, submitted
 * with a code, possibly sent back for named missing items and submitted again, then rejected with a
 * reason or approved; the owner's agreement code activates the store. A rejected applicant can
 * return to the draft with their data kept (A3-03 «يقدر يعيد التقديم»).
 *
 * @extends State<MerchantApplication>
 */
abstract class MerchantApplicationStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Draft::class)
            ->allowTransition([Draft::class, MissingInfo::class], Submitted::class)
            ->allowTransition(Submitted::class, MissingInfo::class)
            ->allowTransition([Submitted::class, MissingInfo::class], Rejected::class)
            ->allowTransition(Submitted::class, Approved::class)
            ->allowTransition(Approved::class, Activated::class)
            ->allowTransition(Rejected::class, Draft::class);
    }

    public function label(): string
    {
        return __('organizations.enums.merchant_application_status.'.$this->getValue());
    }

    /**
     * The applicant may still change the application's data.
     */
    public function isEditable(): bool
    {
        return $this instanceof Draft || $this instanceof MissingInfo;
    }

    /**
     * Waiting for Tayser operations to decide (A-3.1 queue).
     */
    public function awaitsReview(): bool
    {
        return $this instanceof Submitted;
    }
}
