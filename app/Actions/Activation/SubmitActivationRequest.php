<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Contracts\Activation\BankCustomerDirectory;
use App\Data\Activation\ActivationSubmission;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\BankStatus;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
use App\Models\Bank;
use App\Models\Customer;
use App\States\Customers\PendingActivation;
use App\States\Customers\Registered;
use App\States\Customers\Rejected;
use App\Support\Activation\ActivationAudit;
use App\Support\Activation\FieldMatcher;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The customer sends their work and salary data to their bank (GS2-02). The bank must be a partner
 * (GS2-06); the submission is matched field by field against the bank's file right away, and the
 * bank has 24 hours to decide (B-2.0). A rejected customer may correct their data and apply again.
 */
class SubmitActivationRequest
{
    use AsAction;

    public function __construct(private readonly BankCustomerDirectory $directory) {}

    public function handle(Customer $customer, ActivationSubmission $submission): ActivationRequest
    {
        $bank = Bank::query()->where('code', $submission->bankCode)->first();

        if ($bank === null || $bank->status !== BankStatus::Active) {
            throw new ActivationRefused(ActivationRefusalReason::BankNotPartner);
        }

        $this->ensureEligible($customer);

        try {
            return DB::transaction(fn (): ActivationRequest => $this->submit($customer, $bank, $submission));
        } catch (UniqueConstraintViolationException) {
            throw new ActivationRefused(ActivationRefusalReason::RequestAlreadyOpen);
        }
    }

    private function ensureEligible(Customer $customer): void
    {
        if ($customer->status instanceof PendingActivation) {
            throw new ActivationRefused(ActivationRefusalReason::RequestAlreadyOpen);
        }

        if (! $customer->status instanceof Registered && ! $customer->status instanceof Rejected) {
            throw new ActivationRefused(ActivationRefusalReason::NotEligible);
        }
    }

    private function submit(Customer $customer, Bank $bank, ActivationSubmission $submission): ActivationRequest
    {
        $match = FieldMatcher::match($submission, $customer->phone->formatE164(), $this->directory->find($bank, $customer->national_id));

        $request = new ActivationRequest([
            'reference' => 'TMP-'.Str::random(12),
            'submitted_data' => $submission->toSnapshot($customer->national_id),
            'bank_record' => $match->recordSnapshot(),
            'field_matches' => $match->fieldsToArray(),
            'match_outcome' => $match->outcome,
            'salary_in_own_name' => $match->record === null || $match->record->salary_in_own_name,
            'due_at' => now()->addHours(ActivationRequest::DECISION_HOURS),
        ]);
        $request->customer()->associate($customer);
        $request->bank()->associate($bank)->save();
        $request->forceFill(['reference' => sprintf('KYC-%05d', $request->id)])->save();

        $customer->forceFill([
            'employer' => $submission->employer,
            'sector' => $submission->sector,
            'declared_salary_amount' => $submission->declaredSalary->dirham(),
            'account_number' => $submission->accountNumber,
        ])->bank()->associate($bank);
        $customer->status->transitionTo(PendingActivation::class);

        ActivationAudit::record(AuditEvent::ActivationSubmitted, null, $request, 'none', after: ['match_outcome' => $match->outcome->value]);

        return $request;
    }
}
