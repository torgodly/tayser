<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\StockMovementType;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Catalog\StockLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sets how many pieces of a variant a branch holds and whether the branch sells it (MW-2.1
 * stock per branch, MW-2.0 inline quantity edit). The quantity can never drop below what
 * accepted orders have reserved. Branch-bound staff change only their own branch.
 */
class SetBranchStock
{
    use AsAction;

    public function handle(User $actor, ProductVariant $variant, Branch $branch, int $quantity, bool $isAvailable = true): BranchStock
    {
        Gate::forUser($actor)->authorize('manageStock', [$variant->product, $branch]);

        Validator::make(['quantity' => $quantity], ['quantity' => ['integer', 'min:0', 'max:100000']])->validate();

        return DB::transaction(fn (): BranchStock => $this->adjust($actor, $variant, $branch, $quantity, $isAvailable));
    }

    private function adjust(User $actor, ProductVariant $variant, Branch $branch, int $quantity, bool $isAvailable): BranchStock
    {
        $before = [];
        $stock = StockLedger::move($variant, $branch, StockMovementType::Adjust, $quantity, 'adjustment:'.Str::ulid(), function (BranchStock $stock) use ($quantity, $isAvailable, &$before): int {
            if ($quantity < $stock->reserved) {
                throw new CatalogRefusal(CatalogRefusalReason::QuantityBelowReserved, ['reserved' => $stock->reserved]);
            }

            $before = $stock->only(['quantity', 'is_available']);
            $availableBefore = $stock->available();
            $stock->fill(['quantity' => $quantity, 'is_available' => $isAvailable]);

            return $stock->available() - $availableBefore;
        }, $actor);

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::StockAdjusted,
            actor: $actor,
            organization: $actor->organization,
            subject: $stock,
            before: $before,
            after: $stock->only(['quantity', 'is_available']),
        ));

        return $stock;
    }
}
