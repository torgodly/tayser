<?php

declare(strict_types=1);

namespace App\Support\Activation;

use App\Data\Activation\ActivationSubmission;
use App\Data\Activation\MatchResult;
use App\Enums\Activation\FieldMatch;
use App\Enums\Activation\MatchField;
use App\Enums\Activation\MatchOutcome;
use App\Enums\Customers\BankAccountType;
use App\Models\BankCustomerRecord;

/**
 * Compares a submission with the bank's record field by field and names the most blocking outcome:
 * not a customer, name mismatch, account mismatch, joint account, salary difference, or matched.
 * Names are compared after Arabic spelling normalisation (hamza forms, taa marbuta, alef maqsura).
 */
final class FieldMatcher
{
    public static function match(ActivationSubmission $submission, string $phone, ?BankCustomerRecord $record): MatchResult
    {
        if ($record === null) {
            return new MatchResult(array_fill_keys(array_column(MatchField::cases(), 'value'), FieldMatch::Missing), MatchOutcome::NotBankCustomer, null);
        }

        $fields = [
            MatchField::Name->value => self::compare(self::normaliseName($submission->name), self::normaliseName($record->name)),
            MatchField::NationalId->value => FieldMatch::Match,
            MatchField::AccountNumber->value => self::compare($submission->accountNumber, $record->account_number),
            MatchField::AccountType->value => self::compare($submission->accountType->value, $record->account_type->value),
            MatchField::Employer->value => self::compare(self::normaliseName($submission->employer), self::normaliseName((string) $record->employer)),
            MatchField::Salary->value => self::compare((string) $submission->declaredSalary->dirham(), (string) $record->salary_amount),
            MatchField::Phone->value => $record->phone === null ? FieldMatch::Missing : self::compare($phone, $record->phone),
        ];

        return new MatchResult($fields, self::outcome($fields, $record), $record);
    }

    /**
     * @param  array<string, FieldMatch>  $fields
     */
    private static function outcome(array $fields, BankCustomerRecord $record): MatchOutcome
    {
        return match (true) {
            $fields[MatchField::Name->value] !== FieldMatch::Match => MatchOutcome::NameMismatch,
            $fields[MatchField::AccountNumber->value] !== FieldMatch::Match => MatchOutcome::DataMismatch,
            $record->account_type === BankAccountType::Joint => MatchOutcome::JointAccount,
            $fields[MatchField::Salary->value] !== FieldMatch::Match => MatchOutcome::SalaryMismatch,
            default => MatchOutcome::Matched,
        };
    }

    private static function compare(string $submitted, string $onFile): FieldMatch
    {
        return $submitted === $onFile ? FieldMatch::Match : FieldMatch::Mismatch;
    }

    private static function normaliseName(string $name): string
    {
        $name = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $name);

        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($name)));
    }
}
