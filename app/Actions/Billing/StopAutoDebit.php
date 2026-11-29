<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\AutoDebitMandateStatus;
use App\Enums\Billing\BillingMessage;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Billing\BillingRefused;
use App\Models\AutoDebitMandate;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Billing\BillingAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The owner stops the auto-debit (MW-7.2 «يمكنك الإيقاف متى شئت»): debits not yet attempted are
 * cancelled and the store pays by transfer again. The mandate is kept as history.
 */
class StopAutoDebit
{
    use AsAction;

    public function handle(User $owner, Merchant $merchant): AutoDebitMandate
    {
        Gate::forUser($owner)->authorize('manage', [AutoDebitMandate::class, $merchant]);

        return DB::transaction(function () use ($owner, $merchant): AutoDebitMandate {
            $locked = Merchant::query()->lockForUpdate()->findOrFail($merchant->id);
            $mandate = $locked->activeAutoDebitMandate()->lockForUpdate()->first() ?? throw new BillingRefused(BillingRefusalReason::AutoDebitNotActive);

            $mandate->forceFill(['status' => AutoDebitMandateStatus::Stopped, 'stopped_at' => now()]);
            $mandate->stoppedBy()->associate($owner)->save();
            $locked->tayserInvoices()->open()->whereNull('auto_debit_attempted_at')->update(['auto_debit_on' => null]);

            BillingAudit::record(AuditEvent::AutoDebitStopped, $owner, $mandate, ['status' => AutoDebitMandateStatus::Active->value], ['status' => AutoDebitMandateStatus::Stopped->value]);
            NotifyBillingOwners::run($locked, BillingMessage::AutoDebitStopped, subject: ['mandate' => $mandate->public_id]);

            return $mandate;
        });
    }
}
