<?php

declare(strict_types=1);

namespace App\Data\Activation;

use App\Enums\Activation\FieldMatch;
use App\Enums\Activation\MatchField;
use App\Enums\Activation\MatchOutcome;
use App\Models\BankCustomerRecord;

/**
 * The automatic, field-by-field comparison of a submission with the bank's file (B-2.1).
 */
final readonly class MatchResult
{
    /**
     * @param  array<value-of<MatchField>, FieldMatch>  $fields
     */
    public function __construct(
        public array $fields,
        public MatchOutcome $outcome,
        public ?BankCustomerRecord $record,
    ) {}

    /**
     * @return array<string, string>
     */
    public function fieldsToArray(): array
    {
        return array_map(fn (FieldMatch $match): string => $match->value, $this->fields);
    }

    /**
     * What the bank's file said at match time, stored (encrypted) beside the submission.
     *
     * @return array<string, mixed>|null
     */
    public function recordSnapshot(): ?array
    {
        if ($this->record === null) {
            return null;
        }

        return [
            'name' => $this->record->name,
            'account_number' => $this->record->account_number,
            'account_type' => $this->record->account_type->value,
            'salary_in_own_name' => $this->record->salary_in_own_name,
            'employer' => $this->record->employer,
            'salary_amount' => $this->record->salary_amount,
            'existing_deductions_amount' => $this->record->existing_deductions_amount,
            'phone' => $this->record->phone,
        ];
    }
}
