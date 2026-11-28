<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Contracts\Activation\BankCustomerDirectory;
use App\Data\Activation\ActivationSubmission;
use App\Models\ActivationRequest;
use App\Support\Activation\FieldMatcher;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Matches a request again against the bank's current file, inside the caller's transaction: after
 * the customer corrects their salary, or when a requested document arrives (the bank may have
 * corrected its file). Any earlier approval figures are cleared; the officer decides again.
 */
class RematchActivationRequest
{
    use AsAction;

    public function __construct(private readonly BankCustomerDirectory $directory) {}

    public function handle(ActivationRequest $request, ActivationSubmission $submission): ActivationRequest
    {
        $customer = $request->customer;
        $match = FieldMatcher::match($submission, $customer->phone->formatE164(), $this->directory->find($request->bank, $customer->national_id));

        $request->forceFill([
            'submitted_data' => $submission->toSnapshot($customer->national_id),
            'bank_record' => $match->recordSnapshot(),
            'field_matches' => $match->fieldsToArray(),
            'match_outcome' => $match->outcome,
            'salary_in_own_name' => $match->record === null || $match->record->salary_in_own_name,
            'approved_salary_amount' => null,
            'available_amount' => null,
            'decided_at' => null,
            'decided_by_id' => null,
        ]);

        return $request;
    }
}
