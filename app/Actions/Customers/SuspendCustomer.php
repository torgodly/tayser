<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Actions\Governance\RecordAuditEntry;
use App\Contracts\Customers\DeductionActivity;
use App\Data\Governance\AuditRecord;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Customers\CustomerRefusalReason;
use App\Enums\Customers\CustomerSuspensionReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\UserStatus;
use App\Events\Customers\CustomerSuspended;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\Customer;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Notifications\Customers\CustomerSuspendedNotification;
use App\States\Customers\Active;
use App\States\Customers\Suspended;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The customer's bank suspends them with a reason (GS11-03, B-3.3): no new purchases from now on,
 * existing installments keep being deducted, and the Orders domain cancels open orders on the
 * CustomerSuspended event. Refused while a deduction is running (B3-05). A hold on the account or
 * suspected fraud also alerts Tayser risk.
 */
class SuspendCustomer
{
    use AsAction;

    public const int MIN_NOTE_LENGTH = 5;

    public function __construct(private readonly DeductionActivity $deductions) {}

    public function handle(User $actor, Customer $customer, CustomerSuspensionReason $reason, ?string $note = null): Customer
    {
        Gate::forUser($actor)->authorize('suspend', $customer);
        $note = $note === null ? null : trim($note);

        if ($reason->requiresNote() && mb_strlen((string) $note) < self::MIN_NOTE_LENGTH) {
            throw new CustomerActionRefused(CustomerRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $customer, $reason, $note): Customer {
            $locked = Customer::query()->with('bank')->lockForUpdate()->findOrFail($customer->id);

            if (! $locked->status instanceof Active) {
                throw new CustomerActionRefused(CustomerRefusalReason::NotActive);
            }

            if ($this->deductions->isRunningFor($locked)) {
                throw new CustomerActionRefused(CustomerRefusalReason::DeductionRunning);
            }

            $locked->forceFill(['suspension_reason' => $reason, 'suspension_note' => $note, 'suspended_at' => now()])
                ->suspendedBy()->associate($actor);
            $locked->status->transitionTo(Suspended::class);

            $this->audit($actor, $locked, $reason, $note);
            NotifyCustomer::run($locked, CustomerMessage::Suspended);
            CustomerSuspended::dispatch($locked, $reason);
            $this->alertTayserRisk($locked, $reason);

            return $locked;
        });
    }

    private function audit(User $actor, Customer $customer, CustomerSuspensionReason $reason, ?string $note): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::CustomerSuspended,
            actor: $actor,
            organization: $customer->bank,
            subject: $customer,
            reason: $note ?? $reason->value,
            before: ['status' => Active::$name],
            after: ['status' => Suspended::$name, 'suspension_reason' => $reason->value],
        ));
    }

    private function alertTayserRisk(Customer $customer, CustomerSuspensionReason $reason): void
    {
        $tayser = TayserOrganization::query()->first();

        if (! $reason->alertsTayserRisk() || $tayser === null || $customer->bank === null) {
            return;
        }

        $riskTeam = $tayser->users()->where('status', UserStatus::Active)->holdingPermission(AdminPermission::RiskManage)->get();
        Notification::send($riskTeam, CustomerSuspendedNotification::about($customer, $customer->bank->name, $reason));
    }
}
