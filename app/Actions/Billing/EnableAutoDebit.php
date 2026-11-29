<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Identity\VerifyPhoneCode;
use App\Enums\Billing\BillingMessage;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\OtpPurpose;
use App\Exceptions\Billing\BillingRefused;
use App\Models\AutoDebitMandate;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Billing\BillingAudit;
use App\Support\Billing\BillingCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The owner turns on the auto-debit with the texted code (MW-7.2 «تم تفعيل الخصم التلقائي»): the
 * bank holding the store's active transfer account will debit each invoice from the monthly
 * transfer, 5 days after the invoice reaches the owner. Invoices already open are scheduled 5 days
 * from today, so the owner always gets the notice first.
 */
class EnableAutoDebit
{
    use AsAction;

    public function handle(User $owner, Merchant $merchant, string $code): AutoDebitMandate
    {
        Gate::forUser($owner)->authorize('manage', [AutoDebitMandate::class, $merchant]);
        VerifyPhoneCode::run($owner->phone, OtpPurpose::AutoDebitMandate, $code);

        return DB::transaction(function () use ($owner, $merchant): AutoDebitMandate {
            $locked = Merchant::query()->lockForUpdate()->findOrFail($merchant->id);
            $account = $locked->activeTransferAccount()->first() ?? throw new BillingRefused(BillingRefusalReason::NoTransferAccount);

            if ($locked->activeAutoDebitMandate()->exists()) {
                throw new BillingRefused(BillingRefusalReason::AutoDebitAlreadyActive);
            }

            $mandate = new AutoDebitMandate;
            $mandate->forceFill(['enabled_at' => now()]);
            $mandate->merchant()->associate($locked);
            $mandate->bank()->associate($account->bank_id);
            $mandate->enabledBy()->associate($owner)->save();

            $debitOn = BillingCalendar::autoDebitOn(BillingCalendar::today());
            $locked->tayserInvoices()->open()->whereNull('auto_debit_attempted_at')->update(['auto_debit_on' => $debitOn->toDateString()]);

            BillingAudit::record(AuditEvent::AutoDebitEnabled, $owner, $mandate, after: ['bank' => $account->bank_id, 'first_debit_on' => $debitOn->toDateString()]);
            NotifyBillingOwners::run($locked, BillingMessage::AutoDebitEnabled, ['debit_on' => $debitOn->toDateString()], ['mandate' => $mandate->public_id]);

            return $mandate;
        });
    }
}
