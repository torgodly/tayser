<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\SensitiveValue;
use App\Enums\Governance\SensitiveField;
use App\Models\User;
use App\Support\Governance\SensitiveMask;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A sensitive value as the viewer may see it now: revealed only inside their own active
 * reveal window for that record and field, masked otherwise. Read-only.
 */
class PresentSensitiveValue
{
    use AsAction;

    public function handle(User $viewer, Model $subject, SensitiveField $field, string|Lyd $value): SensitiveValue
    {
        $reveal = $viewer->sensitiveReveals()
            ->whereMorphedTo('subject', $subject)
            ->where('field', $field)
            ->activeAt(now())
            ->latest('expires_at')
            ->first();

        return $reveal === null
            ? new SensitiveValue(SensitiveMask::mask($field, $value), null)
            : new SensitiveValue(SensitiveMask::reveal($field, $value), $reveal->expires_at->toImmutable());
    }
}
