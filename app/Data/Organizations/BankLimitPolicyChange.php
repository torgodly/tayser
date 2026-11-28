<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Enums\Governance\ApprovalType;
use App\Enums\Organizations\BankLimitPolicy;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * A proposed bank limit policy (B-11.1): the kind of limit, the default ratio of the salary, and
 * the highest ratio an officer may approve on their own (above it, the manager decides).
 */
final readonly class BankLimitPolicyChange implements ApprovalPayload
{
    public const int MIN_RATIO_BPS = 100;

    public const int MAX_RATIO_BPS = 10_000;

    public function __construct(public BankLimitPolicy $limitPolicy, public int $baseRatioBps, public int $officerLimitRatioBps)
    {
        if ($baseRatioBps < self::MIN_RATIO_BPS || $officerLimitRatioBps > self::MAX_RATIO_BPS || $officerLimitRatioBps < $baseRatioBps) {
            throw new InvalidArgumentException('Ratios are between 1% and 100%, and the officer limit is at least the base ratio.');
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'limit_policy' => ['required', Rule::enum(BankLimitPolicy::class)],
            'base_ratio_bps' => ['required', 'integer', 'between:'.self::MIN_RATIO_BPS.','.self::MAX_RATIO_BPS],
            'officer_limit_ratio_bps' => ['required', 'integer', 'gte:base_ratio_bps', 'max:'.self::MAX_RATIO_BPS],
        ];
    }

    public function type(): ApprovalType
    {
        return ApprovalType::BankLimitPolicyChange;
    }

    /**
     * @return array{limit_policy: string, base_ratio_bps: int, officer_limit_ratio_bps: int}
     */
    public function toArray(): array
    {
        return [
            'limit_policy' => $this->limitPolicy->value,
            'base_ratio_bps' => $this->baseRatioBps,
            'officer_limit_ratio_bps' => $this->officerLimitRatioBps,
        ];
    }

    public static function fromArray(array $stored): static
    {
        return new self(
            BankLimitPolicy::from((string) $stored['limit_policy']),
            (int) $stored['base_ratio_bps'],
            (int) $stored['officer_limit_ratio_bps'],
        );
    }
}
