<?php

declare(strict_types=1);

namespace App\Support\Organizations;

use App\Enums\Organizations\ApplicationStep;
use App\Models\MerchantApplication;
use App\States\Organizations\Draft;

/**
 * Saves a completed step: the furthest step reached moves on, and a draft is kept another 30 days
 * from this save (MW-0.4 «المسودة محفوظة 30 يوماً»).
 */
final class ApplicationProgress
{
    public static function save(MerchantApplication $application, ?ApplicationStep $completed): MerchantApplication
    {
        if ($completed !== null && $completed->next()->value > $application->step->value) {
            $application->step = $completed->next();
        }

        if ($application->status instanceof Draft) {
            $application->expires_at = now()->addDays(MerchantApplication::DRAFT_LIFETIME_DAYS);
        }

        $application->save();

        return $application;
    }
}
