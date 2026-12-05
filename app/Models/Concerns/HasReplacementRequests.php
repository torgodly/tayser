<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ReplacementRequest;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The replacement requests (MW5) of a store, branch, customer, order, order line or variant: each is named by the
 * model's own foreign key on `replacement_requests` (`merchant_id`, `branch_id`, `order_item_id`…).
 */
trait HasReplacementRequests
{
    /**
     * @return HasMany<ReplacementRequest, $this>
     */
    public function replacementRequests(): HasMany
    {
        return $this->hasMany(ReplacementRequest::class);
    }
}
