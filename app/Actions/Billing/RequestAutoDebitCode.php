<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Identity\IssueOtpChallenge;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Identity\OtpPurpose;
use App\Exceptions\Billing\BillingRefused;
use App\Models\AutoDebitMandate;
use App\Models\Merchant;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Texts the owner the code that confirms the auto-debit (MW-7.2 «موافقة الخصم التلقائي بالرمز»).
 * Refused while an auto-debit is active or the store has no confirmed transfer account to debit.
 */
class RequestAutoDebitCode
{
    use AsAction;

    public function handle(User $owner, Merchant $merchant): OtpChallenge
    {
        Gate::forUser($owner)->authorize('manage', [AutoDebitMandate::class, $merchant]);

        if ($merchant->activeAutoDebitMandate()->exists()) {
            throw new BillingRefused(BillingRefusalReason::AutoDebitAlreadyActive);
        }

        if (! $merchant->activeTransferAccount()->exists()) {
            throw new BillingRefused(BillingRefusalReason::NoTransferAccount);
        }

        return IssueOtpChallenge::run($owner->phone, OtpPurpose::AutoDebitMandate, $owner->preferredLocale());
    }
}
