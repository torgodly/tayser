<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\ActiveReveals;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Loads, in one query, the viewer's open reveal windows on a page of records, so a list can
 * present every masked field without a query per value. Read-only.
 */
class LoadActiveReveals
{
    use AsAction;

    /**
     * @param  iterable<Model>  $subjects
     */
    public function handle(User $viewer, iterable $subjects): ActiveReveals
    {
        $byType = collect($subjects)->groupBy(fn (Model $subject): string => $subject->getMorphClass())
            ->map(fn ($group): array => $group->map(fn (Model $subject): mixed => $subject->getKey())->all());

        if ($byType->isEmpty()) {
            return new ActiveReveals(collect());
        }

        $reveals = $viewer->sensitiveReveals()
            ->activeAt(now())
            ->where(function ($query) use ($byType): void {
                foreach ($byType as $type => $ids) {
                    $query->orWhere(fn ($subject) => $subject->where('subject_type', $type)->whereIn('subject_id', $ids));
                }
            })
            ->get();

        return new ActiveReveals($reveals);
    }
}
