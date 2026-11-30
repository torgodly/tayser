<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use App\Exceptions\Catalog\CatalogRefusal;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * One reason an import row was not applied (MW-2.3 «الصفوف التي فيها أخطاء»): the problem («السعر
 * فارغ»), how to fix it («اكتب السعر بالدينار») and its severity: `error` (the cell is wrong),
 * `rejected` (the row is valid but the store's rules refuse it, e.g. a cash-only category) or
 * `warning` (a price moving more than 30% that the upload did not confirm). Written in the
 * import's locale.
 */
final readonly class ProductImportIssue
{
    public const string ERROR = 'error';

    public const string REJECTED = 'rejected';

    public const string WARNING = 'warning';

    public function __construct(public string $problem, public string $fix, public string $severity = self::ERROR) {}

    /**
     * One issue per failed cell rule, in the column order; a rule without its own wording keeps
     * the validator's message and the generic fix.
     *
     * @return list<self>
     */
    public static function fromValidator(Validator $validator): array
    {
        $issues = [];

        foreach ($validator->failed() as $column => $rules) {
            foreach (array_keys($rules) as $rule) {
                $key = 'catalog.import.issues.'.$column.'.'.self::ruleKey((string) $rule, $validator->getData()[$column] ?? null);
                $issues[] = Lang::has($key)
                    ? new self((string) __("{$key}.problem", ['value' => (string) ($validator->getData()[$column] ?? '')]), (string) __("{$key}.fix"))
                    : new self((string) ($validator->errors()->first($column)), (string) __('catalog.import.fixes.default'));
            }
        }

        return $issues;
    }

    /**
     * The wording a failed rule maps to: a price below zero fails `gt` as «negative», not «0».
     */
    private static function ruleKey(string $rule, mixed $value): string
    {
        return $rule === 'Gt' && is_numeric($value) && (float) $value < 0 ? 'negative' : Str::snake($rule);
    }

    /**
     * @return list<self>
     */
    public static function fromRefusal(CatalogRefusal|ValidationException $refusal): array
    {
        if ($refusal instanceof ValidationException) {
            $issues = [];

            foreach ($refusal->validator->errors()->messages() as $key => $messages) {
                foreach ($messages as $message) {
                    $issues[] = $key === 'large_price_change'
                        ? new self($message, (string) __('catalog.import.fixes.large_price_change'), self::WARNING)
                        : new self($message, (string) __(Lang::has("catalog.import.fixes.{$key}") ? "catalog.import.fixes.{$key}" : 'catalog.import.fixes.default'));
                }
            }

            return $issues;
        }

        $fix = 'catalog.import.fixes.'.$refusal->reason->value;

        return [new self($refusal->userMessage(), (string) __(Lang::has($fix) ? $fix : 'catalog.import.fixes.default'), self::REJECTED)];
    }

    /**
     * @return array{problem: string, fix: string, severity: string}
     */
    public function toArray(): array
    {
        return ['problem' => $this->problem, 'fix' => $this->fix, 'severity' => $this->severity];
    }
}
