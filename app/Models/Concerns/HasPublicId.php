<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

/**
 * A ULID `public_id` filled on create; the integer `id` stays the internal primary key.
 * Pair it with `#[RouteKey('public_id')]` on the model.
 */
trait HasPublicId
{
    use HasUlids;

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }
}
