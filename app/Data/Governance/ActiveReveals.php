<?php

declare(strict_types=1);

namespace App\Data\Governance;

use App\Enums\Governance\SensitiveField;
use App\Models\SensitiveReveal;
use App\Support\Governance\SensitiveMask;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One viewer's open reveal windows for a page of records, loaded in one query
 * (LoadActiveReveals); presents each sensitive value masked or revealed without querying again.
 */
final readonly class ActiveReveals
{
    /**
     * @param  Collection<int, SensitiveReveal>  $reveals
     */
    public function __construct(private Collection $reveals) {}

    public function present(Model $subject, SensitiveField $field, string|Lyd $value): SensitiveValue
    {
        $reveal = $this->reveals->first(fn (SensitiveReveal $reveal): bool => $reveal->field === $field
            && $reveal->subject_type === $subject->getMorphClass()
            && $reveal->subject_id === $subject->getKey());

        return $reveal === null
            ? new SensitiveValue(SensitiveMask::mask($field, $value), null)
            : new SensitiveValue(SensitiveMask::reveal($field, $value), $reveal->expires_at->toImmutable());
    }
}
