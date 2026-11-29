<?php

declare(strict_types=1);

namespace App\Data\LimitIncrease;

use App\Enums\Governance\ApprovalType;
use App\Support\Governance\ApprovalPayload;
use App\Support\Money\Lyd;

/**
 * An officer's recommendation above their authority (B-4.1 «رفع للمدير بتوصية», e.g. «قبول جزئي
 * 50%»): the monthly increase to approve and the deduction ratio it leads to. The limit-increase
 * request is the approval's subject and the officer's note is the approval's reason.
 */
final readonly class LimitIncreaseRecommendation implements ApprovalPayload
{
    public function __construct(public Lyd $increase, public int $ratioAfterBps) {}

    public function type(): ApprovalType
    {
        return ApprovalType::LimitIncreaseRecommendation;
    }

    /**
     * @return array{increase_amount: int, ratio_after_bps: int}
     */
    public function toArray(): array
    {
        return ['increase_amount' => $this->increase->dirham(), 'ratio_after_bps' => $this->ratioAfterBps];
    }

    public static function fromArray(array $stored): static
    {
        $amount = $stored['increase_amount'] ?? null;
        $ratio = $stored['ratio_after_bps'] ?? null;

        return new self(Lyd::ofDirham(is_int($amount) ? $amount : 0), is_int($ratio) ? $ratio : 0);
    }
}
